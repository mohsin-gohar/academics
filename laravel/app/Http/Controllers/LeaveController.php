<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Staff leave intake: any staff member can apply for their own leave.
 *
 * Approvals stay in Hr\LeaveController. Requests are always created for
 * the authenticated user with the school from their session, so a user
 * can never file leave on behalf of someone else.
 */
class LeaveController extends Controller
{
    public function my(): View
    {
        $user = Auth::user();

        $requests = LeaveRequest::where('school_id', $user->school_id)
            ->where('user_id', $user->id)
            ->with('approvedBy:id,full_name')
            ->orderByDesc('created_at')
            ->get();

        return view('leave.index', ['user' => $user, 'requests' => $requests]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        if (! $schoolId) {
            return back()->withErrors(['school' => 'A school context is required to request leave.']);
        }

        $validated = $request->validate([
            'leave_type' => ['required', 'in:Medical,Personal,Study,Other'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $leave = DB::transaction(function () use ($validated, $user, $schoolId) {
            $leave = LeaveRequest::create([
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'leave_type' => $validated['leave_type'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'reason' => $validated['reason'],
                'status' => 'Pending',
            ]);

            // Notify the school's approvers so the request is actionable.
            $approvers = User::where('school_id', $schoolId)
                ->where('is_active', 1)
                ->whereIn('role', ['school_admin', 'admin', 'hr_manager'])
                ->pluck('id');

            if ($approvers->isNotEmpty()) {
                $rows = [];
                foreach ($approvers as $approverId) {
                    $rows[] = [
                        'school_id' => $schoolId,
                        'user_id' => $approverId,
                        'title' => 'New leave request',
                        'message' => sprintf(
                            '%s requested %s leave from %s to %s.',
                            $user->full_name,
                            $validated['leave_type'],
                            $validated['start_date'],
                            $validated['end_date']
                        ),
                        'icon' => 'fa-calendar-times',
                        'color' => 'warning',
                        'link' => route('hr.leave'),
                        'is_read' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                Notification::insert($rows);
            }

            return $leave;
        });

        return redirect()
            ->route('leave.my')
            ->with('success', 'Leave request submitted for approval.');
    }
}
