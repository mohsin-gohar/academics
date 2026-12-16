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

        $students = \App\Models\User::where('school_id', $schoolId)
            ->where('role', 'student')
            ->with('studentProfile')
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
            'amount' => ['required', 'numeric', 'min:0.01'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $student = \App\Models\Student::where('school_id', $schoolId)
            ->where(function ($q) use ($data) {
                $q->where('id', $data['student_id'])->orWhere('user_id', $data['student_id']);
            })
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
                    'invoice_number' => 'INV-' . $schoolId . '-' . now()->format('ymdHis') . '-' . random_int(10, 99),
                    'title' => $data['title'],
                    'amount' => $data['amount'],
                    'due_date' => $data['due_date'],
                    'status' => 'unpaid',
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $user->id,
                ]);
                $created = true;
            } catch (\Illuminate\Database\QueryException $e) {
                $driverCode = $e->errorInfo[1] ?? null;

                if (! in_array($driverCode, [1062, 19], true)) {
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
        Gate::authorize('fees.manage', $user);

        $data = $request->validate([
            'invoice_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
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
                ->whereIn('status', ['unpaid', 'overdue'])
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                $notFound = true;
                return false;
            }

            $alreadyPaid = (float) Payment::where('invoice_id', $invoice->id)->sum('amount');
            $outstanding = round((float) $invoice->amount - $alreadyPaid, 2);

            if (round((float) $data['amount'], 2) > $outstanding) {
                // Surface as a validation error, not an uncaught exception (B9).
                throw ValidationException::withMessages([
                    'amount' => 'Amount exceeds outstanding balance of ' . number_format($outstanding, 2) . '.',
                ]);
            }

            Payment::create([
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
