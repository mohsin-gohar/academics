<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $notifications = Notification::forRecipient($user)->orderByDesc('created_at')->orderByDesc('id')->paginate(30);
        return view('notifications.index', compact('user', 'notifications'));
    }

    public function markAsRead(string $id): RedirectResponse
    {
        $notification = Notification::forRecipient(Auth::user())->findOrFail($id);
        if (! $notification->is_read) {
            $notification->markAsRead();
        }
        return back()->with('success', 'Notification marked as read.');
    }

    public function markAsUnread(string $id): RedirectResponse
    {
        $notification = Notification::forRecipient(Auth::user())->findOrFail($id);
        $notification->markAsUnread();
        return back()->with('success', 'Notification marked as unread.');
    }

    public function markAllAsRead(): RedirectResponse
    {
        Notification::forRecipient(Auth::user())->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        return back()->with('success', 'All notifications marked as read.');
    }
}
