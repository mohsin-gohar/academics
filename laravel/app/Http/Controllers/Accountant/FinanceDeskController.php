<?php

namespace App\Http\Controllers\Accountant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceDeskController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $kpi = [
            'unpaid' => Invoice::where('school_id', $schoolId)
                ->whereIn('status', ['unpaid', 'overdue'])
                ->sum('amount'),
            'collected' => Payment::where('school_id', $schoolId)->sum('amount'),
            'overdue' => Invoice::where('school_id', $schoolId)
                ->where('status', 'overdue')->count(),
        ];

        $openInvoices = Invoice::where('school_id', $schoolId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->with(['student', 'payments'])
            ->orderBy('due_date', 'asc')
            ->get();

        return view('accountant.finance-desk', compact('user', 'kpi', 'openInvoices'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $students = \App\Models\User::where('school_id', $schoolId)
            ->where('role', 'student')
            ->with('studentProfile')
            ->orderBy('full_name')
            ->get();

        return view('accountant.fees.create', compact('user', 'students'));
    }

    public function storePayment(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'invoice_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $invoice = Invoice::where('id', $request->invoice_id)
            ->where('school_id', $schoolId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->first();

        if (! $invoice) {
            return back()->withErrors(['invoice_id' => 'Invoice not found or already settled.']);
        }

        $alreadyPaid = $invoice->payments->sum('amount');
        $outstanding = $invoice->amount - $alreadyPaid;
        if ($request->amount > $outstanding + 0.005) {
            return back()->withErrors(['amount' => 'Amount exceeds outstanding balance.']);
        }

        DB::transaction(function () use ($invoice, $request, $user) {
            Payment::create([
                'school_id' => $invoice->school_id,
                'invoice_id' => $invoice->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'method' => $request->method,
                'reference' => $request->reference,
                'received_by' => $user->id,
            ]);

            $totalPaid = $invoice->fresh()->payments->sum('amount');
            if ($totalPaid >= $invoice->amount - 0.005) {
                $invoice->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_method' => $request->method,
                    'transaction_ref' => $request->reference,
                ]);
            }
        });

        return back()->with('success', 'Payment recorded successfully.');
    }
}
