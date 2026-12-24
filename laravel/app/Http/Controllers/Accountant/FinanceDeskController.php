<?php

namespace App\Http\Controllers\Accountant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\ActivityLog;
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

        $openInvoices = Invoice::where('school_id', $schoolId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->with(['student' => fn ($q) => $q->where('school_id', $schoolId), 'payments' => fn ($q) => $q->where('school_id', $schoolId)])
            ->orderBy('due_date', 'asc')
            ->get();

        $kpi = [
            'unpaid' => $openInvoices->sum('balance'),
            'collected' => Payment::where('school_id', $schoolId)->whereHas('invoice', fn ($q) => $q->where('school_id', $schoolId))->sum('amount'),
            'overdue' => $openInvoices->filter(fn ($invoice) => $invoice->balance > 0 && $invoice->due_date?->lt(today()))->count(),
        ];

        $submissionKey = (string) Str::uuid();

        return view('accountant.finance-desk', compact('user', 'kpi', 'openInvoices', 'submissionKey'));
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
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        try {
            DB::transaction(function () use ($schoolId, $request, $user) {
            $invoice = Invoice::where('school_id', $schoolId)
                ->where('id', $request->invoice_id)
                ->whereHas('student', fn ($q) => $q->where('school_id', $schoolId))
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                throw ValidationException::withMessages(['invoice_id' => 'Invoice not found in your school.']);
            }

            // Retry of an already recorded receipt is safe, including a fully paid invoice.
            $existing = Payment::where('school_id', $schoolId)->where('idempotency_key', $request->idempotency_key)->first();
            if ($existing) {
                if ((int) $existing->invoice_id !== (int) $invoice->id
                    || (int) round((float) $existing->amount * 100) !== (int) round((float) $request->amount * 100)
                    || $existing->payment_date->toDateString() !== \Illuminate\Support\Carbon::parse($request->payment_date)->toDateString()
                    || $existing->method !== $request->method || $existing->reference !== $request->reference) {
                    throw ValidationException::withMessages(['idempotency_key' => 'This receipt was already recorded with different details. Reload the form.']);
                }
                return;
            }

            if (! in_array($invoice->status, ['unpaid', 'overdue'], true)) {
                throw ValidationException::withMessages(['invoice_id' => 'Invoice is already settled or cancelled.']);
            }

            // Compare currency in integer minor units to avoid floating-point rounding.
            $alreadyPaid = (int) round((float) $invoice->payments()->where('school_id', $schoolId)->sum('amount') * 100);
            $outstanding = (int) round((float) $invoice->amount * 100) - $alreadyPaid;
            $amount = (int) round((float) $request->amount * 100);
            if ($amount > $outstanding) {
                throw ValidationException::withMessages(['amount' => 'Amount exceeds outstanding balance.']);
            }

            $payment = Payment::create([
                'school_id' => $invoice->school_id,
                'invoice_id' => $invoice->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'method' => $request->method,
                'reference' => $request->reference,
                'received_by' => $user->id,
                'idempotency_key' => $request->idempotency_key,
            ]);
            ActivityLog::create(['user_id' => $user->id, 'action' => 'payment.record', 'entity_type' => 'payment', 'entity_id' => $payment->id, 'description' => 'Recorded offline payment.']);

            if ($amount === $outstanding) {
                $invoice->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_method' => $request->method,
                    'transaction_ref' => $request->reference,
                ]);
            }
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['idempotency_key' => 'This receipt was already submitted. Reload to check the recorded payment.']);
        }

        return back()->with('success', 'Payment recorded successfully.');
    }
}
