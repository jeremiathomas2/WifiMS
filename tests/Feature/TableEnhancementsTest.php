<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Package;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_server_paginated_tables_render_advanced_controls(): void
    {
        $user = $this->admin();

        foreach (range(1, 12) as $index) {
            Subscriber::create([
                'name' => "Subscriber {$index}",
                'phone' => '+25570000'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                'status' => 'active',
                'created_by' => $user->id,
            ]);
        }

        $this->actingAs($user)
            ->get('/subscribers?per_page=10')
            ->assertOk()
            ->assertSee('pagination-wrap', false)
            ->assertSee('name="per_page"', false)
            ->assertSee('Showing', false)
            ->assertSee('of <strong>12</strong>', false);
    }

    public function test_client_tables_use_shared_pagination_and_three_dot_actions(): void
    {
        $user = $this->admin();

        Package::create([
            'name' => 'Daily Plan',
            'price' => 2000,
            'duration_unit' => 'day',
            'duration_value' => 1,
            'speed_limit_mbps' => 5,
            'device_limit' => 2,
            'is_active' => true,
        ]);

        Branch::create(['name' => 'Main Branch', 'status' => 'active']);

        $this->actingAs($user)
            ->get('/subscriptions/packages')
            ->assertOk()
            ->assertSee('data-table-actions-toggle', false)
            ->assertSee('data-table-actions-menu', false)
            ->assertSee('Edit package');

        $this->actingAs($user)
            ->get('/sites/branches')
            ->assertOk()
            ->assertSee('pagination-wrap', false)
            ->assertSee('data-table-actions-toggle', false);
    }

    public function test_shell_keeps_sidebar_mounted_without_profile_or_logout(): void
    {
        $this->actingAs($this->admin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('id="pageContent"', false)
            ->assertSee('id="pageScripts"', false)
            ->assertSee("localStorage.getItem('wifi-manage-theme')", false)
            ->assertSee('submenu-icon', false)
            ->assertDontSee('sidebar-footer', false)
            ->assertDontSee('nav-link-button', false);
    }
}
