<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $notifications = $user->notifications()
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (DatabaseNotification $notification) => $this->serialize($notification))
            ->values();

        return response()->json([
            'ok' => true,
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $notifications,
        ]);
    }

    public function read(Request $request, string $notification): JsonResponse
    {
        $record = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $record->markAsRead();

        return response()->json([
            'ok' => true,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'ok' => true,
            'unread_count' => 0,
        ]);
    }

    public function destroy(Request $request, string $notification): JsonResponse
    {
        $record = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $record->delete();

        return response()->json([
            'ok' => true,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function preferences(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('settings.notifications', [
            'preferences' => array_merge(User::notificationPreferenceDefaults(), $user->notification_preferences ?? []),
            'labels' => User::notificationPreferenceLabels(),
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'payment_received' => ['nullable', 'boolean'],
            'refund_requested' => ['nullable', 'boolean'],
            'refund_updated' => ['nullable', 'boolean'],
            'network_alert' => ['nullable', 'boolean'],
            'expiry_alert' => ['nullable', 'boolean'],
        ]);

        $preferences = [];

        foreach (array_keys(User::notificationPreferenceDefaults()) as $key) {
            $preferences[$key] = (bool) ($validated[$key] ?? false);
        }

        $user->forceFill(['notification_preferences' => $preferences])->save();

        return redirect()
            ->route('settings.notifications')
            ->with('status', 'Notification preferences updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(DatabaseNotification $notification): array
    {
        $data = $notification->data ?? [];

        return [
            'id' => $notification->id,
            'title' => $data['title'] ?? 'System notification',
            'message' => $data['message'] ?? '',
            'url' => $data['url'] ?? null,
            'icon' => $data['icon'] ?? 'fa-bell',
            'severity' => $data['severity'] ?? 'info',
            'event' => $data['event'] ?? 'system',
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toIso8601String(),
            'created_human' => $notification->created_at?->diffForHumans(),
        ];
    }
}
