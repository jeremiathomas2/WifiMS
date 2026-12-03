<?php

namespace Tests\Feature;

use App\Models\AccessPoint;
use App\Models\Branch;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Router;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NetworkPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_network_pages_render_without_a_configured_router(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        foreach ([
            'network.firewall',
            'network.queues',
            'network.pppoe',
            'network.walled-garden',
            'wireless.ssid-management',
            'wireless.signal-monitor',
            'network.interfaces',
            'network.dhcp',
        ] as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk()
                ->assertSee('No router configured yet.');
        }
    }

    public function test_access_point_inventory_uses_real_synced_records(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $branch = Branch::create(['name' => 'Mikocheni']);
        $router = Router::create([
            'branch_id' => $branch->id,
            'name' => 'Core Router',
            'ip_address' => '192.168.88.1',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);

        AccessPoint::create([
            'router_id' => $router->id,
            'name' => 'Lobby AP',
            'mac' => 'AA:BB:CC:DD:EE:FF',
            'model' => 'hAP ac2',
            'status' => 'online',
            'channel' => '6',
            'clients_count' => 12,
            'last_seen_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('wireless.access-points'))
            ->assertOk()
            ->assertSee('Lobby AP')
            ->assertSee('Core Router')
            ->assertSee('Mikocheni')
            ->assertSee('AA:BB:CC:DD:EE:FF')
            ->assertSee('Online');
    }

    public function test_login_page_uses_real_branding_and_active_packages(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        Package::create([
            'name' => 'Daily Pass',
            'price' => 2000,
            'duration_unit' => 'day',
            'duration_value' => 1,
            'speed_limit_mbps' => 5,
            'device_limit' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('network.login-page'))
            ->assertOk()
            ->assertSee('Daily Pass')
            ->assertSee('Active Packages')
            ->assertSee(route('portal.index'));
    }

    public function test_mobile_money_page_uses_real_collection_records(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $method = PaymentMethod::create([
            'name' => 'M-Pesa',
            'code' => 'mpesa',
            'is_active' => true,
        ]);

        Payment::create([
            'method_id' => $method->id,
            'method_name' => $method->name,
            'reference' => 'MPESA-TEST-001',
            'amount' => 2000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('billing.mobile-money'))
            ->assertOk()
            ->assertSee('M-Pesa')
            ->assertSee('MPESA-TEST-001')
            ->assertSee('Collected Today')
            ->assertSee('TZS 2,000');
    }
}
