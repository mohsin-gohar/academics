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
            'discount_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'discount_reason' => ['nullable', 'string', 'max:150'],
            'installments_count' => ['nullable', 'integer', 'min:1', 'max:12'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $grossCents = (int) round((float) $data['amount'] * 100);
        $discountCents = (int) round((float) ($data['discount_amount'] ?? 0) * 100);
        if ($discountCents >= $grossCents) {
            throw ValidationException::withMessages(['discount_amount' => 'Discount / scholarship must be less than the invoice amount.']);
        }

        $student = \App\Models\Student::where('school_id', $schoolId)
            ->where('id', $data['student_id'])
            ->firstOrFail();

        $invoiceNumber = 'INV-' . Str::upper(Str::random(24));
        $installmentsCount = (int) ($data['installments_count'] ?? 1);

        DB::transaction(function () use ($schoolId, $student, $invoiceNumber, $data, $user, $grossCents, $discountCents, $installmentsCount) {
            $invoice = Invoice::create([
                'school_id' => $schoolId,
                'student_id' => $student->id,
                'invoice_number' => $invoiceNumber,
                'title' => $data['title'],
                'amount' => $data['amount'],
                'discount_amount' => number_format($discountCents / 100, 2, '.', ''),
                'discount_reason' => $data['discount_reason'] ?? null,
                'due_date' => $data['due_date'],
                'issued_at' => now(),
                'status' => 'unpaid',
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            if ($installmentsCount > 1) {
                $netCents = $grossCents - $discountCents;
                $baseCents = intdiv($netCents, $installmentsCount);
                $remainder = $netCents % $installmentsCount;
                $firstDue = \Illuminate\Support\Carbon::parse($data['due_date']);

                for ($i = 1; $i <= $installmentsCount; $i++) {
                    $partCents = $baseCents + ($i === 1 ? $remainder : 0);
                    \App\Models\InvoiceInstallment::create([
                        'school_id' => $schoolId,
                        'invoice_id' => $invoice->id,
                        'installment_number' => $i,
                        'title' => "Installment {$i} of {$installmentsCount}",
                        'amount' => number_format($partCents / 100, 2, '.', ''),
                        'due_date' => $firstDue->copy()->addMonthsNoOverflow($i - 1)->toDateString(),
                        'status' => 'pending',
                    ]);
                }
            }
        });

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
            $netCents = max(0, (int) round((float) $invoice->amount * 100) - (int) round((float) ($invoice->discount_amount ?? 0) * 100));
            $outstanding = $netCents - $alreadyPaid;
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

            $totalPaidAfter = $alreadyPaid + $amount;
            $cumulative = 0;
            foreach ($invoice->installments()->where('school_id', $schoolId)->orderBy('installment_number')->get() as $installment) {
                $cumulative += (int) round((float) $installment->amount * 100);
                if ($totalPaidAfter >= $cumulative && $installment->status !== 'paid') {
                    $installment->update(['status' => 'paid']);
                }
            }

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

    public function cancelInvoice(int $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        Gate::authorize('fees.manage');

        DB::transaction(function () use ($schoolId, $id, $user) {
            $invoice = Invoice::where('school_id', $schoolId)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($invoice->payments()->where('school_id', $schoolId)->exists()) {
                throw ValidationException::withMessages(['invoice' => 'Invoices with recorded payments cannot be cancelled.']);
            }
            if (! in_array($invoice->status, ['unpaid', 'overdue'], true)) {
                throw ValidationException::withMessages(['invoice' => 'Invoice is already paid or cancelled.']);
            }
            $invoice->update(['status' => 'cancelled']);
            $invoice->installments()->where('school_id', $schoolId)->update(['status' => 'cancelled']);
            ActivityLog::create(['user_id' => $user->id, 'action' => 'invoice.cancelled', 'entity_type' => 'Invoice', 'entity_id' => $invoice->id, 'description' => $invoice->invoice_number]);
        });

        return back()->with('success', 'Unpaid invoice cancelled; history retained.');
    }
}
