<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $notifications = Notification::where('school_id', $schoolId)
            ->orWhereNull('school_id')
            ->where(function ($query) {
                $query->where('user_id', $user->id)
                      ->orWhere(function ($query) {
                          $query->whereNull('user_id');
                      });
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return view('notifications.index', compact('user', 'notifications'));
    }

    public function markAsRead(string $id): \Illuminate\Http\RedirectResponse
    {
        $notification = Notification::where('school_id', Auth::user()->school_id)
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(): \Illuminate\Http\RedirectResponse
    {
        Notification::where('school_id', Auth::user()->school_id)
            ->where('is_read', false)
            ->where('user_id', Auth::user()->id)
            ->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}