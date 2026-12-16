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
        $schoolId = $user->school_id;

        // Paginated: this is the fastest-growing table per user (one row per
        // recipient per announcement), so it must never load unbounded.
        // Read state lives on the recipient's own row: every row is owned by
        // exactly one user, so one user's read action can never change
        // another user's state. Platform-wide rows (school_id NULL) stay
        // visible, but ownership by user_id is mandatory in every branch.
        $notifications = Notification::where(function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId)->orWhereNull('school_id');
            })
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25);

        return view('notifications.index', compact('user', 'notifications'));
    }

    public function markAsRead(string $id): RedirectResponse
    {
        $user = Auth::user();
        // Ownership is mandatory: the notification must belong to the acting
        // user. Rows without a recipient (user_id NULL) are never claimable,
        // so a broadcast row can never be flipped for every recipient at once.
        $notification = Notification::where('id', $id)
            ->where('user_id', $user->id)
            ->where(function ($q) use ($user) {
                $q->where('school_id', $user->school_id)->orWhereNull('school_id');
            })
            ->firstOrFail();

        $notification->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(): RedirectResponse
    {
        $user = Auth::user();
        Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
