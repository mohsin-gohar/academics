<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if ($user->role !== 'principal' || ! $user->school_id) {
            abort(403, 'You do not have permission to access the Principal dashboard.');
        }

        $school = $user->school_id;
        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);
        $pendingLeave = \App\Models\LeaveRequest::where('school_id', $school)->pending()
            ->where('user_id', '!=', $user->id)
            ->where(fn ($q) => $q->whereNull('submitted_by')->orWhere('submitted_by','!=',$user->id))
            ->whereHas('user', fn ($q) => $q->where('school_id', $school))
            ->with(['user' => fn ($q) => $q->where('school_id', $school)])
            ->oldest()->limit(8)->get()->map(fn ($lr) => [
                'id'=>$lr->id, 'full_name'=>$lr->user?->full_name ?? 'Unknown applicant',
                'leave_type'=>$lr->leave_type, 'dates'=>$lr->start_date?->format('d M').' – '.$lr->end_date?->format('d M Y'),
            ])->all();
        $pendingExpenses = \App\Models\Expense::where('school_id',$school)->pending()
            ->orderBy('expense_date')->limit(8)->get()->map(fn($ex)=>[
                'id'=>$ex->id,'title'=>$ex->title,'created'=>$ex->expense_date?->format('d M Y'),'amount'=>$ex->amount,
            ])->all();
        return view('principal.dashboard', compact('user','insights','pendingLeave','pendingExpenses'));
    }
}
