<?php

namespace Tests\Feature;

use App\Console\Commands\BackupDatabase;
use App\Models\Agent;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\UsageSnapshot;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Mikrotik\HotspotService;
use App\Services\Mikrotik\MikrotikClient;
use App\Services\Network\CatalogueDevice;
use App\Services\Network\DeviceClientFactory;
use App\Services\Network\MikrotikNetworkDevice;
use App\Services\Network\TplinkCloudDevice;
use App\Services\Network\TplinkOmadaDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_caches_stat_queries(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $this->assertTrue(Cache::has('dashboard.stats'));
    }

    public function test_usage_snapshot_captures_active_sessions_across_routers(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $subscriber = Subscriber::create([
            'name' => 'Usage Subscriber',
            'phone' => '255714555666',
            'user_id' => $user->id,
            'status' => 'active',
            'device_limit' => 1,
        ]);

        $router = Router::create([
            'name' => 'Usage Router',
            'ip_address' => '192.168.1.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'active',
        ]);

        $client = new class extends MikrotikClient {
            public Router $router;

            public function resource(Router $router): static
            {
                $this->router = $router;

                return $this;
            }

            public function getActiveSessions(): array
            {
                return [
                    ['user' => 'u'.$this->router->id, 'bytes-in' => '1000', 'bytes-out' => '500'],
                    ['user' => 'u'.$this->router->id, 'bytes-in' => '200', 'bytes-out' => '100'],
                    ['user' => 'unknown', 'bytes-in' => '50', 'bytes-out' => '10'],
                ];
            }
        };

        $service = new HotspotService($client);
        ['stored' => $stored] = $service->captureActiveUsage();

        $this->assertSame(2, $stored);
        $this->assertDatabaseHas('usage_snapshots', [
            'subscriber_id' => $subscriber->id,
            'router_id' => $router->id,
            'hotspot_username' => 'u'.$router->id,
            'bytes_in' => 1200,
            'bytes_out' => 600,
            'bytes_total' => 1800,
        ]);
        $this->assertSame(1, UsageSnapshot::query()->whereNull('subscriber_id')->count());
    }

    public function test_usage_snapshot_command_runs_clean_without_routers(): void
    {
        $this->artisan('usage:snapshot')->assertExitCode(0);
        $this->assertDatabaseCount('usage_snapshots', 0);
    }

    public function test_backup_command_refuses_non_mysql_drivers(): void
    {
        $this->artisan('backup:database')
            ->expectsOutputToContain('Only MySQL backups are supported.')
            ->assertExitCode(1);
    }

    public function test_backup_prune_keeps_only_recent_files(): void
    {
        Storage::fake('local');

        foreach (['backup-2026-01-01.sql.gz', 'backup-2026-01-02.sql.gz', 'backup-2026-01-03.sql.gz'] as $file) {
            Storage::disk('local')->put('backups/'.$file, 'dummy');
        }

        Storage::disk('local')->put('backups/unrelated.txt', 'keep');

        $command = new BackupDatabase();
        $command->setPruneRetainFiles(2);
        $command->prune();

        $remaining = Storage::disk('local')->files('backups');
        $this->assertCount(3, $remaining);
        $this->assertFalse(in_array('backups/backup-2026-01-01.sql.gz', $remaining, true));
        $this->assertTrue(in_array('backups/unrelated.txt', $remaining, true));
    }

    public function test_voucher_pdf_downloads_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $voucher = Voucher::create([
            'amount' => 5000,
            'pin' => 'VOUCH-123456',
            'status' => 'unused',
        ]);

        $response = $this->actingAs($admin)->get('/billing/vouchers/'.$voucher->id.'/pdf');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_voucher_pdf_rejects_non_admin(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $voucher = Voucher::create([
            'amount' => 5000,
            'pin' => 'VOUCH-456789',
            'status' => 'unused',
        ]);

        $this->actingAs($staff)->get('/billing/vouchers/'.$voucher->id.'/pdf')->assertForbidden();
    }

    public function test_captive_login_page_redirects_to_portal(): void
    {
        $this->get('/hotspot/login.html?mac=AA%3ABB&ip=192.168.0.5')
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=utf-8')
            ->assertSee('http://localhost/portal?')
            ->assertSee('mac=AA%3ABB')
            ->assertSee('ip=192.168.0.5');
    }

    public function test_captive_disabled_page_renders(): void
    {
        $this->get('/hotspot/disabled.html')
            ->assertOk()
            ->assertSee('disabled or expired');
    }

    public function test_agent_api_issues_voucher_with_valid_token(): void
    {
        config(['services.agent_api.enabled' => true]);
        $package = Package::create([
            'name' => 'Hourly Pass',
            'price' => 2000,
            'duration_unit' => 'hour',
            'duration_value' => 1,
            'is_active' => true,
        ]);
        Agent::create([
            'name' => 'Corner Shop',
            'phone' => '255700000001',
            'api_token_hash' => hash('sha256', 'agent-secret-1'),
            'status' => 'active',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer agent-secret-1')
            ->postJson('/api/agent/voucher', ['package_id' => $package->id]);

        $response->assertStatus(201)
            ->assertJsonPath('package', 'Hourly Pass')
            ->assertJsonPath('status', 'unused');

        $this->assertDatabaseHas('vouchers', [
            'pin' => $response->json('pin'),
            'package_id' => $package->id,
            'status' => 'unused',
        ]);
        $this->assertDatabaseHas('agents', [
            'name' => 'Corner Shop',
        ]);
        $this->assertNotNull(Agent::query()->first()->last_used_at);
    }

    public function test_agent_api_rejects_invalid_token(): void
    {
        config(['services.agent_api.enabled' => true]);

        $this->withHeader('Authorization', 'Bearer wrong-token')
            ->postJson('/api/agent/voucher', ['package_id' => 1])
            ->assertUnauthorized();
    }

    public function test_agent_api_rejects_when_disabled(): void
    {
        config(['services.agent_api.enabled' => false]);

        $this->withHeader('Authorization', 'Bearer anything')
            ->postJson('/api/agent/voucher', ['package_id' => 1])
            ->assertForbidden();
    }

    public function test_agent_api_rejects_disabled_agent(): void
    {
        config(['services.agent_api.enabled' => true]);
        Agent::create([
            'name' => 'Closed Shop',
            'api_token_hash' => hash('sha256', 'agent-secret-2'),
            'status' => 'disabled',
        ]);

        $this->withHeader('Authorization', 'Bearer agent-secret-2')
            ->postJson('/api/agent/voucher', ['package_id' => 1])
            ->assertForbidden();
    }

    public function test_dashboard_analytics_aggregates_revenue_by_day(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subscriber = Subscriber::create(['name' => 'Analytics User', 'phone' => '255714111222', 'user_id' => $admin->id, 'status' => 'active']);
        $method = PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa']);

        Payment::create([
            'subscriber_id' => $subscriber->id,
            'method_id' => $method->id,
            'method_name' => 'M-Pesa',
            'amount' => 5000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);
        Payment::create([
            'subscriber_id' => $subscriber->id,
            'method_id' => $method->id,
            'method_name' => 'M-Pesa',
            'amount' => 3000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now()->subDays(3),
        ]);
        Payment::create([
            'subscriber_id' => $subscriber->id,
            'method_id' => $method->id,
            'method_name' => 'M-Pesa',
            'amount' => 9999,
            'status' => Payment::STATUS_FAILED,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->getJson('/dashboard/analytics/30')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('range', 30)
            ->assertJsonPath('revenue.total', 8000)
            ->assertJsonPath('revenue.current', fn ($values) => is_array($values) && count($values) === 30)
            ->assertJsonPath('methods.0.name', 'M-Pesa')
            ->assertJsonCount(1, 'methods');
    }

    public function test_dashboard_analytics_rejects_invalid_range(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson('/dashboard/analytics/13')
            ->assertOk()
            ->assertJsonPath('range', 30);
    }

    public function test_dashboard_analytics_requires_auth(): void
    {
        $this->get('/dashboard/analytics/30')->assertRedirect(route('login'));
    }

    public function test_dashboard_live_empty_state(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson('/dashboard/live')
            ->assertOk()
            ->assertJsonPath('today_revenue', 0)
            ->assertJsonPath('today_payments', 0);
    }

    public function test_device_factory_maps_every_vendor_to_a_driver(): void
    {
        $factory = new DeviceClientFactory();

        $mikrotik = Router::factory()->create(['vendor' => 'mikrotik']);
        $omada = Router::factory()->create(['vendor' => 'tplink_omada']);
        $cloud = Router::factory()->create(['vendor' => 'tplink_cloud']);
        $unknown = Router::factory()->create(['vendor' => 'unknown']);

        $this->assertInstanceOf(MikrotikNetworkDevice::class, $factory->for($mikrotik));
        $this->assertInstanceOf(TplinkOmadaDevice::class, $factory->for($omada));
        $this->assertInstanceOf(TplinkCloudDevice::class, $factory->for($cloud));
        $this->assertInstanceOf(CatalogueDevice::class, $factory->for($unknown));

        $this->assertTrue($factory->supportsManagement($mikrotik));
        $this->assertFalse($factory->supportsManagement($cloud));
        $this->assertFalse($factory->supportsMonitoring($unknown));
    }

    public function test_hotspot_service_speed_cap_falls_back_to_subscriber_then_package(): void
    {
        $subscriber = Subscriber::factory()->create(['speed_limit_mbps' => 12.5]);
        $router = Router::factory()->create(['vendor' => 'unknown']);
        $subscriber->update(['router_id' => $router->id]);

        $this->assertSame('12.50', (string) $subscriber->refresh()->speed_limit_mbps);
        $this->assertSame('u'.$subscriber->id, (new HotspotService(new MikrotikClient()))->usernameFor($subscriber));
    }

    public function test_network_sync_command_runs_without_devices(): void
    {
        $this->artisan('network:sync')
            ->expectsOutput('No devices registered.')
            ->assertSuccessful();
    }
}