<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\SalaryStructure;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Payroll write workflow.
 *
 * Read-only before Wave 3; now supports the full ledger cycle:
 * 1. Maintain a per-employee salary structure (school-scoped, one per user).
 * 2. Generate a payroll period: items are computed server-side from the
 *    active salary structures (gross = basic + allowances; tax = gross x
 *    tax_rate; net = gross - tax). Totals are never taken from the client.
 * 3. Mark a period paid: every item flips to paid with a timestamp and
 *    payment reference inside one transaction.
 *
 * Financial actions re-check the `payroll.manage` gate server-side; the
 * route-level role allowlist alone is not trusted (principal can view
 * payroll but must not run it).
 */
class PayrollController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $periods = PayrollPeriod::where('school_id', $schoolId)
            ->withCount('items')
            ->orderByDesc('start_date')
            ->get();

        $payrollItems = PayrollItem::where('school_id', $schoolId)
            ->with(['user:id,full_name', 'period:id,period_label'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $structures = SalaryStructure::where('school_id', $schoolId)
            ->with('user:id,full_name,role')
            ->orderBy('user_id')
            ->get();

        $staff = User::where('school_id', $schoolId)
            ->where('is_active', 1)
            ->whereNotIn('role', ['student', 'parent'])
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'role']);

        return view('hr.payroll', compact(
            'user', 'periods', 'payrollItems', 'structures', 'staff'
        ));
    }

    public function storeStructure(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        if (! $user->can('payroll.manage')) {
            abort(403, 'You do not have permission to manage payroll.');
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer'],
            'basic_salary' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'housing_allowance' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'other_allowance' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $employee = User::where('school_id', $schoolId)
            ->where('id', $validated['user_id'])
            ->whereNotIn('role', ['student', 'parent'])
            ->first();

        if (! $employee) {
            return back()->withErrors(['user_id' => 'Staff member not found in your school.']);
        }

        SalaryStructure::updateOrCreate(
            ['school_id' => $schoolId, 'user_id' => $employee->id],
            [
                'basic_salary' => $validated['basic_salary'],
                'housing_allowance' => $validated['housing_allowance'] ?? 0,
                'transport_allowance' => $validated['transport_allowance'] ?? 0,
                'other_allowance' => $validated['other_allowance'] ?? 0,
                'tax_rate' => $validated['tax_rate'],
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]
        );

        return back()->with('success', 'Salary structure saved for ' . $employee->full_name . '.');
    }

    public function generate(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        if (! $user->can('payroll.manage')) {
            abort(403, 'You do not have permission to run payroll.');
        }

        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:60'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $existing = PayrollPeriod::where('school_id', $schoolId)
            ->whereDate('start_date', $validated['start_date'])
            ->whereDate('end_date', $validated['end_date'])
            ->exists();

        if ($existing) {
            return back()->withErrors(['start_date' => 'A payroll period already exists for those dates.']);
        }

        $generated = DB::transaction(function () use ($validated, $schoolId, $user) {
            $period = PayrollPeriod::create([
                'school_id' => $schoolId,
                'period_label' => $validated['period_label'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => 'open',
                'created_by' => $user->id,
            ]);

            $structures = SalaryStructure::where('school_id', $schoolId)
                ->where('is_active', 1)
                ->get();

            foreach ($structures as $structure) {
                $gross = (float) $structure->basic_salary
                    + (float) $structure->housing_allowance
                    + (float) $structure->transport_allowance
                    + (float) $structure->other_allowance;
                $tax = round($gross * ((float) $structure->tax_rate / 100), 2);

                PayrollItem::create([
                    'school_id' => $schoolId,
                    'period_id' => $period->id,
                    'user_id' => $structure->user_id,
                    'gross_salary' => round($gross, 2),
                    'deductions' => 0,
                    'tax_amount' => $tax,
                    'net_salary' => round($gross - $tax, 2),
                    'status' => 'draft',
                ]);
            }

            return $period;
        });

        $count = $generated->items()->count();

        return back()->with('success', sprintf(
            'Payroll period "%s" created with %d salary item%s.',
            $generated->period_label,
            $count,
            $count === 1 ? '' : 's'
        ));
    }

    public function pay(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        if (! $user->can('payroll.manage')) {
            abort(403, 'You do not have permission to run payroll.');
        }

        $validated = $request->validate([
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $period = PayrollPeriod::where('school_id', $schoolId)->findOrFail($id);

        if ($period->status === 'paid') {
            return back()->withErrors(['period' => 'This payroll period is already paid.']);
        }

        DB::transaction(function () use ($period, $validated) {
            $now = now();

            PayrollItem::where('period_id', $period->id)
                ->where('school_id', $period->school_id)
                ->where('status', '!=', 'paid')
                ->update([
                    'status' => 'paid',
                    'paid_at' => $now,
                    'payment_reference' => $validated['payment_reference'] ?? null,
                ]);

            $period->update(['status' => 'paid']);
        });

        return back()->with('success', 'Payroll period "' . $period->period_label . '" marked as paid.');
    }
}
