<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\LeaveWorkflow;
use Illuminate\Http\Request;

class LeaveDeskController extends Controller
{
    private function selfAuthorized(Request $request): void
    {
        $user = $request->user();
        abort_unless($user->school_id && ($user->isStudent() || $user->isStaff()), 403);
    }

    private function payload(Request $request): array
    {
        return $request->validate([
            'leave_type' => 'required|in:Medical,Personal,Study,Other',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
        ]);
    }

    public function index(Request $request)
    {
        $this->selfAuthorized($request);
        $leaveRequests = LeaveRequest::where('school_id', $request->user()->school_id)
            ->where('user_id', $request->user()->id)->latest('id')->paginate(20);
        return view('leave.self', compact('leaveRequests'));
    }

    public function submit(Request $request, LeaveWorkflow $workflow)
    {
        $this->selfAuthorized($request);
        $workflow->submit($request->user(), $this->payload($request));
        return redirect()->route('leave.self')->with('success', 'Leave request recorded for review.');
    }

    public function submitForChild(Request $request, LeaveWorkflow $workflow)
    {
        abort_unless($request->user()->isParent(), 403);
        $child = $request->validate(['student_id' => 'required|integer'])['student_id'];
        $workflow->submit($request->user(), $this->payload($request), (int) $child);
        return redirect()->route('parent.leave-requests', ['student' => $child])->with('success', 'Leave request recorded for review.');
    }
}
