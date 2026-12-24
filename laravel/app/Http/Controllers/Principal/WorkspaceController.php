<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $pendingLeave = LeaveRequest::where('school_id', $schoolId)
            ->where('status', 'Pending')
            ->with('user')
            ->orderBy('created_at', 'asc')
            ->get();

        $pendingExpenses = Expense::where('school_id', $schoolId)
            ->where('status', 'pending')
            ->with('createdBy')
            ->orderBy('expense_date', 'asc')
            ->get();

        $teacherRows = User::where('school_id', $schoolId)
            ->where('role', 'teacher')
            ->orderBy('full_name')
            ->get();

        $stats = [
            'students' => \App\Models\Student::where('school_id', $schoolId)->where('status', 'Active')->count(),
            'teachers' => User::where('school_id', $schoolId)->where('role', 'teacher')->where('is_active', 1)->count(),
            'pendingLeave' => $pendingLeave->count(),
            'pendingExpenses' => $pendingExpenses->count(),
        ];

        return view('principal.workspace', compact('user', 'pendingLeave', 'pendingExpenses', 'teacherRows', 'stats'));
    }

    public function decide(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'action' => ['required', 'in:leave_decide,expense_decide'],
            'id' => ['required', 'integer'],
            'decision' => ['required', 'in:approve,reject'],
        ]);

        if ($request->action === 'leave_decide') {
            if (! $user->can('leave.approve')) {
                return back()->withErrors(['decision' => 'Not authorized.']);
            }
            $record = LeaveRequest::where('id', $request->id)
                ->where('school_id', $schoolId)
                ->where('status', 'Pending')
                ->first();
            if ($record) {
                $updated = $record->newQuery()->where('school_id', $schoolId)->whereKey($record->id)->where('status', $record->status)->update([
                    'status' => $request->decision === 'approve' ? 'Approved' : 'Rejected',
                    'approved_by' => $user->id,
                ]);
                abort_unless($updated === 1, 409, 'Request already decided.');
            return back()->with('success', 'Leave request ' . $request->decision . '.');
            }
            return back()->withErrors(['id' => 'Leave request not found or already decided.']);
        }

        if ($request->action === 'expense_decide') {
            if (! $user->can('expenses.approve')) {
                return back()->withErrors(['decision' => 'Not authorized.']);
            }
            $record = Expense::where('id', $request->id)
                ->where('school_id', $schoolId)
                ->where('status', 'pending')
                ->first();
            if ($record) {
                $updated = $record->newQuery()->where('school_id', $schoolId)->whereKey($record->id)->where('status', $record->status)->update([
                    'status' => $request->decision === 'approve' ? 'approved' : 'rejected',
                    'approved_by' => $user->id,
                ]);
                abort_unless($updated === 1, 409, 'Expense already decided.');
                return back()->with('success', 'Expense ' . $request->decision . '.');
            }
            return back()->withErrors(['id' => 'Expense not found or already decided.']);
        }

        return back();
    }
}
