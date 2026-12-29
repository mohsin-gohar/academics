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
            ->whereHas('user', fn ($q) => $q->where('school_id', $schoolId))
            ->with('user', 'approvedBy')
            ->orderBy('created_at', 'desc')
            ->paginate(30);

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

        app(\App\Services\LeaveWorkflow::class)->decide($user, (int) $request->id, $request->decision);
        return back()->with('success', 'Leave request decision recorded.');
    }
}
