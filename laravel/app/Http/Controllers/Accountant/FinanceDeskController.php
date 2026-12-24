<?php

namespace App\Http\Controllers\Accountant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Str;

class FinanceDeskController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $kpi = [
            'unpaid' => Invoice::outstandingForSchool($schoolId),
            'collected' => Payment::where('school_id', $schoolId)->sum('amount'),
            'overdue' => Invoice::where('school_id', $schoolId)
                ->where('status', 'overdue')->count(),
        ];

        $openInvoices = Invoice::where('school_id', $schoolId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->with('student')->withSum('payments as paid_total', 'amount')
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

        // invoice_number is globally unique; two invoices created in the same
        // second can collide on the timestamp+random suffix. Retry on the
        // unique violation instead of failing with HTTP 500.
        $created = false;

        for ($attempt = 0; $attempt < 5 && ! $created; $attempt++) {
            try {
                Invoice::create([
                    'school_id' => $schoolId,
                    'student_id' => $student->id,
                    'invoice_number' => 'INV-' . $schoolId . '-' . Str::upper(Str::random(24)),
                    'title' => $data['title'],
                    'amount' => $data['amount'],
                    'due_date' => $data['due_date'],
                    'status' => 'unpaid',
                    'issued_at' => now(),
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $user->id,
                ]);
                $created = true;
            } catch (\Illuminate\Database\QueryException $e) {
                $driverCode = $e->errorInfo[1] ?? null;

                $uniqueViolation = $driverCode === 1062
                    || ($driverCode === 19 && str_contains($e->getMessage(), 'UNIQUE constraint failed: invoices.invoice_number'));
                if (! $uniqueViolation) {
                    throw $e;
                }
            }
        }

        if (! $created) {
            return back()->withErrors(['title' => 'Could not allocate a unique invoice number, please try again.'])->withInput();
        }

        return redirect()->route('accountant.finance-desk')->with('success', 'Invoice created successfully.');
    }

    public function storePayment(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: only accountant, principal, or admin can record payments
        Gate::authorize('payments.record');

        $data = $request->validate([
            'invoice_id' => ['required', 'integer'],
            'request_id' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $notFound = false;
        $recorded = DB::transaction(function () use ($data, $schoolId, $user, &$notFound) {
            // Invoice fetch and row lock must happen INSIDE the transaction,
            // otherwise the lock is released immediately under autocommit and
            // concurrent payments can both pass the outstanding check (B7/S11).
            $invoice = Invoice::where('school_id', $schoolId)
                ->where('id', $data['invoice_id'])
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                $notFound = true;
                return false;
            }

            $previous = Payment::where('school_id', $schoolId)->where('request_id', $data['request_id'])->first();
            if ($previous) {
                if ((int) $previous->invoice_id !== (int) $invoice->id
                    || $previous->amount !== number_format((float) $data['amount'], 2, '.', '')
                    || $previous->payment_date->toDateString() !== $data['payment_date']
                    || $previous->method !== $data['method']
                    || $previous->reference !== ($data['reference'] ?? null)) {
                    throw ValidationException::withMessages(['request_id' => 'This payment request was already used with different details.']);
                }
                return true;
            }
            if (! in_array($invoice->status, ['unpaid', 'overdue'], true)) {
                $notFound = true;
                return false;
            }

            $alreadyPaid = (int) round((float) Payment::where('invoice_id', $invoice->id)->sum('amount') * 100);
            $outstanding = (int) round((float) $invoice->amount * 100) - $alreadyPaid;

            if ((int) round((float) $data['amount'] * 100) > $outstanding) {
                // Surface as a validation error, not an uncaught exception (B9).
                throw ValidationException::withMessages([
                    'amount' => 'Amount exceeds outstanding balance of ' . number_format($outstanding / 100, 2) . '.',
                ]);
            }

            Payment::create([
                'request_id' => $data['request_id'],
                'school_id' => $invoice->school_id,
                'invoice_id' => $invoice->id,
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'received_by' => $user->id,
            ]);

            $totalPaid = (float) Payment::where('invoice_id', $invoice->id)->sum('amount');
            if ($totalPaid >= (float) $invoice->amount - 0.005) {
                $invoice->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_method' => $data['method'],
                    'transaction_ref' => $data['reference'] ?? null,
                ]);
            }

            return true;
        });

        if ($notFound) {
            return back()->withErrors(['invoice_id' => 'Invoice not found or already settled.']);
        }

        return back()->with('success', 'Payment recorded successfully.');
    }
}
