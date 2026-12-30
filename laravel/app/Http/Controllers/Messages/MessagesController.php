<?php

namespace App\Http\Controllers\Messages;

use App\Http\Controllers\Controller;
use App\Models\{Message, User};
use App\Services\InAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MessagesController extends Controller
{
    private function school(Request $request): int
    {
        $user = $request->user();
        abort_unless($user && $user->school_id && $user->is_active, 403);

        return (int) $user->school_id;
    }

    public function index(Request $request): View
    {
        $schoolId = $this->school($request);
        $user = $request->user();
        $box = $request->query('box', 'inbox');
        if (! in_array($box, ['inbox', 'sent', 'unread'], true)) {
            $box = 'inbox';
        }
        $q = trim((string) $request->query('q', ''));

        $messages = Message::where('school_id', $schoolId)
            ->with(['sender' => fn ($s) => $s->where('school_id', $schoolId), 'receiver' => fn ($r) => $r->where('school_id', $schoolId)])
            ->where(function ($query) use ($user, $box) {
                if ($box === 'sent') {
                    $query->where('sender_id', $user->id);
                } elseif ($box === 'unread') {
                    $query->where('receiver_id', $user->id)->where('read_status', false);
                } else {
                    $query->where('receiver_id', $user->id);
                }
            })
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(fn ($inner) => $inner->where('subject', 'like', $like)->orWhere('content', 'like', $like));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $recipientsQuery = User::where('school_id', $schoolId)
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->orderBy('full_name');
        if (! $user->isStaff()) {
            $recipientsQuery->whereIn('role', ['school_admin', 'admin', 'principal', 'teacher', 'accountant', 'hr_manager', 'librarian', 'transport_manager']);
        }
        $recipients = $recipientsQuery->get(['id', 'full_name', 'role']);
        $unreadCount = Message::where('school_id', $schoolId)->where('receiver_id', $user->id)->where('read_status', false)->count();

        return view('messages.index', compact('messages', 'recipients', 'box', 'q', 'unreadCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        $schoolId = $this->school($request);
        $user = $request->user();

        $data = $request->validate([
            'receiver_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $schoolId)->where('is_active', true)],
            'subject' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:5000'],
        ]);

        if ((int) $data['receiver_id'] === (int) $user->id) {
            return back()->withErrors(['receiver_id' => 'You cannot send a message to yourself.'])->withInput();
        }

        $receiver = User::where('school_id', $schoolId)->where('is_active', true)->findOrFail($data['receiver_id']);
        if (! $user->isStaff() && ! $receiver->isStaff()) {
            return back()->withErrors(['receiver_id' => 'Please message a staff member or educator at your institution.'])->withInput();
        }

        Message::create([
            'school_id' => $schoolId,
            'sender_id' => $user->id,
            'receiver_id' => $receiver->id,
            'subject' => $data['subject'],
            'content' => $data['content'],
            'type' => ucfirst($user->role),
            'read_status' => false,
        ]);

        InAppNotifier::send(
            $schoolId,
            $receiver->id,
            'New message: '.$data['subject'],
            'From '.$user->full_name,
            route('messages.index'),
            'fa-envelope',
            'info'
        );

        return redirect()->route('messages.index', ['box' => 'sent'])->with('success', 'Message sent.');
    }

    public function markRead(Request $request, int $id): RedirectResponse
    {
        $schoolId = $this->school($request);
        $message = Message::where('school_id', $schoolId)->where('receiver_id', $request->user()->id)->findOrFail($id);
        $message->update(['read_status' => true]);

        return back()->with('success', 'Message marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $schoolId = $this->school($request);
        Message::where('school_id', $schoolId)->where('receiver_id', $request->user()->id)->where('read_status', false)->update(['read_status' => true]);

        return back()->with('success', 'All messages marked as read.');
    }
}
