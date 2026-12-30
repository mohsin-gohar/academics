<?php

namespace App\Http\Controllers\Accountant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if ($user->role !== 'accountant') {
            abort(403, 'You do not have permission to access the Accountant dashboard.');
        }

        $sid = $user->school_id;
        $finance = app(\App\Services\DashboardInsights::class);
        $invoiced = (float) ($finance->invoiceQuery($sid)->where('status', '!=', 'cancelled')
            ->selectRaw('COALESCE(SUM(CASE WHEN amount > COALESCE(discount_amount,0) THEN amount - COALESCE(discount_amount,0) ELSE 0 END), 0) as net_total')
            ->value('net_total') ?? 0);
        $collected = (float) $finance->paymentQuery($sid)->sum('amount');
        $outstanding = $finance->outstanding($sid);
        $todayCollected = (float) $finance->paymentQuery($sid)->whereDate('payment_date', now()->toDateString())->sum('amount');
        $openInvoices = $finance->invoiceQuery($sid)->whereIn('status', ['unpaid', 'overdue'])
            ->with(['student' => fn ($q) => $q->where('school_id', $sid), 'payments' => fn ($q) => $q->where('school_id', $sid)])
            ->orderBy('due_date')->limit(8)->get();
        $currency = \App\Services\InstitutionProfile::currency($user->school);
        $insights = $finance->forUser($user);

        return view('accountant.dashboard', compact('user', 'insights', 'invoiced', 'collected', 'outstanding', 'todayCollected', 'openInvoices', 'currency'));
    }
}
