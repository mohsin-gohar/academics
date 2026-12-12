<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $leaveRequests = LeaveRequest::where('school_id', $schoolId)
            ->with('user', 'approvedBy')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('hr.leave', compact('user', 'leaveRequests'));
    }

    public function decide(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'id' => ['required', 'integer'],
            'decision' => ['required', 'in:approve,reject'],
        ]);

        if (! $user->can('leave.approve')) {
            return back()->withErrors(['decision' => 'Not authorized.']);
        }

        $record = LeaveRequest::where('id', $request->id)
            ->where('school_id', $schoolId)
            ->where('status', 'Pending')
            ->first();

        if ($record) {
            $record->update([
                'status' => $request->decision === 'approve' ? 'Approved' : 'Rejected',
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);
            return back()->with('success', 'Leave request ' . $request->decision . '.');
        }

        return back()->withErrors(['id' => 'Leave request not found or already decided.']);
    }
}
