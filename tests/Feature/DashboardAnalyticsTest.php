<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Analytics\DashboardAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Analytics snapshots are cached for 60 seconds. Tests create their own
        // fixtures, so start each one with an empty cache.
        Cache::flush();
    }

    public function test_dashboard_analytics_respects_branch_and_package_filters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $branchA = Branch::create(['name' => 'Mikocheni']);
        $branchB = Branch::create(['name' => 'Masaki']);
        $packageA = $this->package('Daily Pass', 2000);
        $packageB = $this->package('Weekly Pass', 8000);
        $method = PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa']);

        $subscriberA = $this->subscriber($admin, $branchA);
        $subscriberB = $this->subscriber($admin, $branchB);

        Payment::create([
            'subscriber_id' => $subscriberA->id,
            'package_id' => $packageA->id,
            'method_id' => $method->id,
            'method_name' => $method->name,
            'amount' => 10000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now()->subDay(),
        ]);
        Payment::create([
            'subscriber_id' => $subscriberB->id,
            'package_id' => $packageB->id,
            'method_id' => $method->id,
            'method_name' => $method->name,
            'amount' => 25000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($admin)->getJson(route('dashboard.analytics', [
            'preset' => 'custom',
            'from' => now()->subDays(2)->toDateString(),
            'to' => now()->toDateString(),
            'branch_id' => $branchA->id,
            'package_id' => $packageA->id,
        ]));

        $response->assertOk()
            ->assertJsonPath('meta.preset', 'custom')
            ->assertJsonPath('meta.filters.branch_id', $branchA->id)
            ->assertJsonPath('meta.filters.package_id', $packageA->id);

        $this->assertEquals(10000.0, (float) $response->json('kpis.revenue.value'));
        $this->assertEquals(1, (int) $response->json('kpis.successful_payments.value'));

        $packages = collect($response->json('tables.packages'))->keyBy('name');
        $this->assertCount(1, $packages);
        $this->assertEquals(10000.0, (float) $packages['Daily Pass']['revenue']);
    }

    public function test_live_analytics_payload_is_cache_safe_plain_data(): void
    {
        $method = PaymentMethod::create(['name' => 'Cash', 'code' => 'cash']);

        Payment::create([
            'method_id' => $method->id,
            'method_name' => $method->name,
            'amount' => 1500,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $live = app(DashboardAnalytics::class)->live();

        $this->assertIsArray($live['recent']);
        $this->assertSame('—', $live['recent'][0]['subscriber']);
    }

    public function test_dashboard_page_renders_with_analytics_boot_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('window.dashboardData', false)
            ->assertSee('id="revenueChart"', false)
            ->assertSee('Detailed analytics', false);
    }

    public function test_analytics_export_includes_bom_safe_headers_and_formula_neutralisation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $branch = Branch::create(['name' => '=SUM(A1:A2)']);
        $package = $this->package('Daily Pass', 2000);
        $method = PaymentMethod::create(['name' => 'Cash', 'code' => 'cash']);
        $subscriber = $this->subscriber($admin, $branch);

        Payment::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'method_id' => $method->id,
            'method_name' => $method->name,
            'amount' => 2000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard.analytics.export', [
            'preset' => 'today',
            'dataset' => 'branches',
        ]));

        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBFBranch,", $csv);
        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
        $this->assertStringContainsString('2000', $csv);
    }

    public function test_analytics_rejects_invalid_custom_ranges(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->getJson(route('dashboard.analytics', [
            'preset' => 'custom',
            'from' => '2026-05-10',
            'to' => '2026-05-01',
        ]))->assertUnprocessable();
    }

    private function package(string $name, float $price): Package
    {
        return Package::create([
            'name' => $name,
            'price' => $price,
            'duration_unit' => 'day',
            'duration_value' => 1,
            'speed_limit_mbps' => 5,
            'device_limit' => 2,
            'is_active' => true,
        ]);
    }

    private function subscriber(User $creator, Branch $branch): Subscriber
    {
        return Subscriber::create([
            'branch_id' => $branch->id,
            'name' => 'Subscriber '.$branch->name,
            'phone' => '+2557'.random_int(10000000, 99999999),
            'email' => 'subscriber'.$branch->id.'@example.com',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
    }
}
