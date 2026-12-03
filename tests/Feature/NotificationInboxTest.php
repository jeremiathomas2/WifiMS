<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\OperationalNotification;
use App\Services\Notifications\InAppNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_api_is_scoped_to_the_authenticated_user(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);

        $admin->notify($this->notification('Payment received', 'A subscriber paid TZS 20,000.'));
        $operator->notify($this->notification('Network alert', 'One device is offline.'));

        $adminResponse = $this->actingAs($admin)->getJson(route('notifications.index'));

        $adminResponse->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.title', 'Payment received');

        $operatorResponse = $this->actingAs($operator)->getJson(route('notifications.index'));

        $operatorResponse->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.title', 'Network alert');

        $adminNotification = $admin->notifications()->first();

        $this->actingAs($operator)
            ->postJson(route('notifications.read', $adminNotification->id))
            ->assertNotFound();

        $this->actingAs($operator)
            ->deleteJson(route('notifications.destroy', $adminNotification->id))
            ->assertNotFound();
    }

    public function test_notifications_can_be_marked_read_and_deleted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $admin->notify($this->notification('First', 'First notification.'));
        $admin->notify($this->notification('Second', 'Second notification.'));

        $first = $admin->notifications()->latest()->first();
        $second = $admin->notifications()->oldest()->first();

        $this->actingAs($admin)
            ->postJson(route('notifications.read', $first->id))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->assertNotNull($first->fresh()->read_at);

        $this->actingAs($admin)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(0, $admin->unreadNotifications()->count());

        $this->actingAs($admin)
            ->deleteJson(route('notifications.destroy', $second->id))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertDatabaseMissing('notifications', ['id' => $second->id]);
    }

    public function test_notification_preferences_page_renders(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('settings.notifications'))
            ->assertOk()
            ->assertSee('In-app alerts')
            ->assertSee('Successful payments');
    }

    public function test_notification_preferences_control_which_events_are_delivered(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('settings.notifications.update'), [
                'payment_received' => '1',
            ])
            ->assertRedirect(route('settings.notifications'))
            ->assertSessionHas('status');

        $admin->refresh();

        $this->assertTrue($admin->wantsNotification('payment_received'));
        $this->assertFalse($admin->wantsNotification('network_alert'));

        $service = app(InAppNotificationService::class);
        $service->notify($admin, 'network_alert', 'Should be skipped', 'Disabled preference.');
        $service->notify($admin, 'payment_received', 'Should arrive', 'Enabled preference.');

        $notifications = $admin->notifications()->get();

        $this->assertCount(1, $notifications);
        $this->assertSame('Should arrive', $notifications->first()->data['title']);
    }

    private function notification(string $title, string $message): OperationalNotification
    {
        return new OperationalNotification([
            'title' => $title,
            'message' => $message,
            'url' => route('dashboard'),
            'icon' => 'fa-bell',
            'severity' => 'info',
            'event' => 'payment_received',
        ]);
    }
}
