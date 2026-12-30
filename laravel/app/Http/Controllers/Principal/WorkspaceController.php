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
            ->where('user_id', '!=', $user->id)
            ->whereHas('user', fn ($q) => $q->where('school_id', $schoolId))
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
            app(\App\Services\LeaveWorkflow::class)->decide($user, (int) $request->id, $request->decision);
            return back()->with('success', 'Leave request decision recorded.');
        }

        if ($request->action === 'expense_decide') {
            if (! $user->can('expenses.approve')) {
                return back()->withErrors(['decision' => 'Not authorized.']);
            }
            $newStatus = $request->decision === 'approve' ? 'approved' : 'rejected';
            $decided = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $schoolId, $user, $newStatus) {
                $record = Expense::where('id', $request->id)
                    ->where('school_id', $schoolId)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();
                if (! $record) {
                    return false;
                }
                $record->update([
                    'status' => $newStatus,
                    'approved_by' => $user->id,
                ]);
                \App\Models\ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'expense_'.$newStatus,
                    'entity_type' => 'Expense',
                    'entity_id' => $record->id,
                    'description' => $record->title,
                ]);
                return true;
            });
            if ($decided) {
                return back()->with('success', 'Expense '.$newStatus.'.');
            }
            return back()->withErrors(['id' => 'Expense not found or already decided.']);
        }

        return back();
    }
}
