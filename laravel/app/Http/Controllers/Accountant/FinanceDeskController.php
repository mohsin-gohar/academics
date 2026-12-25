<?php

namespace App\Http\Controllers\Accountant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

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

        // Authorization: only accountant, principal, or admin can create fees
        Gate::authorize('fees.manage', $user);

        $students = \App\Models\Student::where('school_id', $schoolId)
            ->orderBy('full_name')
            ->get();

        return view('accountant.fees.create', compact('user', 'students'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        Gate::authorize('fees.manage', $user);

        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $student = \App\Models\Student::where('school_id', $schoolId)
            ->where('id', $data['student_id'])
            ->firstOrFail();

        $invoiceNumber = 'INV-' . Str::upper(Str::random(24));

        Invoice::create([
            'school_id' => $schoolId,
            'student_id' => $student->id,
            'invoice_number' => $invoiceNumber,
            'title' => $data['title'],
            'amount' => $data['amount'],
            'due_date' => $data['due_date'],
            'issued_at' => now(),
            'status' => 'unpaid',
            'notes' => $data['notes'] ?? null,
            'created_by' => $user->id,
        ]);

        return redirect()->route('accountant.finance-desk')->with('success', 'Invoice created successfully.');
    }

    public function storePayment(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: only accountant, principal, or admin can record payments
        Gate::authorize('payments.record');

        $request->validate([
            'invoice_id' => ['required', 'integer'],
            'request_id' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($schoolId, $request, $user) {
            $invoice = Invoice::where('school_id', $schoolId)
                ->where('id', $request->invoice_id)
                ->whereIn('status', ['unpaid', 'overdue'])
                ->lockForUpdate()
                ->first();

            if (Payment::where('school_id', $schoolId)->where('request_id', $request->request_id)->exists()) {
                throw ValidationException::withMessages(['invoice_id' => 'This payment was already recorded.']);
            }
            if (! $invoice) {
                throw ValidationException::withMessages(['invoice_id' => 'Invoice not found or already settled.']);
            }

            // Compare currency in integer minor units to avoid floating-point rounding.
            $alreadyPaid = (int) round((float) $invoice->payments()->sum('amount') * 100);
            $outstanding = (int) round((float) $invoice->amount * 100) - $alreadyPaid;
            $amount = (int) round((float) $request->amount * 100);
            if ($amount > $outstanding) {
                throw ValidationException::withMessages(['amount' => 'Amount exceeds outstanding balance.']);
            }

            Payment::create([
                'request_id' => $request->request_id,
                'school_id' => $invoice->school_id,
                'invoice_id' => $invoice->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'method' => $request->method,
                'reference' => $request->reference,
                'received_by' => $user->id,
            ]);

            if ($amount === $outstanding) {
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
