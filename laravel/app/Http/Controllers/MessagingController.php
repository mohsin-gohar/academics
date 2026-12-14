<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Staff messaging inbox.
 *
 * Mirrors the parent messaging module: staff read their inbox/sent
 * messages and can write to any active user in their own school.
 * Receiver identity, role/type agreement and tenant isolation are
 * enforced server-side exactly as in the parent flow.
 */
class MessagingController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $messageType = $request->type ?? 'all';

        $messages = Message::where('school_id', $schoolId)
            ->with(['sender:id,full_name,role', 'receiver:id,full_name,role'])
            ->where(function ($query) use ($user, $messageType) {
                if ($messageType === 'sent') {
                    $query->where('sender_id', $user->id);
                } elseif ($messageType === 'received') {
                    $query->where('receiver_id', $user->id);
                } else {
                    $query->where('sender_id', $user->id)
                        ->orWhere('receiver_id', $user->id);
                }
            })
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get();

        return view('messaging.index', [
            'user' => $user,
            'messages' => $messages,
            'messageType' => $messageType,
            'staffDirectory' => $this->directory($schoolId),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'receiver_id' => ['required', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        // Tenant isolation: the receiver must belong to the same school
        // and be active. Staff may message any colleague or guardian in
        // their school; no receiver_type declaration is trusted.
        $receiver = User::where('id', $request->receiver_id)
            ->where('school_id', $schoolId)
            ->where('is_active', 1)
            ->first();

        if (! $receiver) {
            return back()->withErrors(['receiver_id' => 'Receiver not found in your school or is inactive.']);
        }

        if ((int) $receiver->id === (int) $user->id) {
            return back()->withErrors(['receiver_id' => 'You cannot send a message to yourself.']);
        }

        Message::create([
            'school_id' => $schoolId,
            'sender_id' => $user->id,
            'receiver_id' => $receiver->id,
            'receiver_type' => $receiver->role,
            'content' => $request->message,
            'subject' => $request->subject,
            'type' => 'General',
            'read_status' => 0,
        ]);

        return back()->with('success', 'Message sent to ' . $receiver->full_name . '.');
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();

        $message = Message::where('school_id', $user->school_id)
            ->where('receiver_id', $user->id)
            ->findOrFail($id);

        if (! $message->read_status) {
            $message->update(['read_status' => 1]);
        }

        return back()->with('success', 'Message marked as read.');
    }

    private function directory(int $schoolId)
    {
        return User::where('school_id', $schoolId)
            ->where('is_active', 1)
            ->where('id', '!=', Auth::id())
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'role']);
    }
}
