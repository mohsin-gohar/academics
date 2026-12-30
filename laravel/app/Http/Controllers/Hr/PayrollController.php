<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\EmployeeProfile;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\SalaryStructure;
use App\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $schoolId = $user->school_id;
        $payrollItems = PayrollItem::where('school_id', $schoolId)
            ->with(['user' => fn ($q) => $q->where('school_id', $schoolId), 'period' => fn ($q) => $q->where('school_id', $schoolId)])->latest('id')->paginate(50);
        $totalNet = PayrollItem::where('school_id', $schoolId)->where('status', 'paid')->sum('net_salary');
        $periods = PayrollPeriod::where('school_id', $schoolId)->withCount(['items' => fn ($q) => $q->where('school_id', $schoolId)])->latest('start_date')->get();
        $employees = $this->eligibleEmployees($schoolId)->with(['user', 'salaryStructure' => fn ($q) => $q->where('school_id', $schoolId)])->orderBy('employee_number')->get();

        return view('hr.payroll', compact('user', 'payrollItems', 'totalNet', 'periods', 'employees'));
    }

    private function eligibleEmployees(int $schoolId)
    {
        return EmployeeProfile::where('school_id', $schoolId)->whereIn('status', ['active', 'on_leave'])
            ->whereHas('user', fn ($q) => $q->where('school_id', $schoolId)->where('is_active', true)->whereNotIn('role', ['student', 'parent', 'super_admin']));
    }

    public function setSalary(Request $request)
    {
        $schoolId = $request->user()->school_id;
        $data = $request->validate([
            'employee_id' => ['required', 'integer'],
            'basic_salary' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'housing_allowance' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'transport_allowance' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'other_allowance' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'tax_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $schoolId, $data) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $employee = $this->eligibleEmployees($schoolId)->whereKey($data['employee_id'])->lockForUpdate()->firstOrFail();
            $gross = $this->minor($data['basic_salary']) + $this->minor($data['housing_allowance']) + $this->minor($data['transport_allowance']) + $this->minor($data['other_allowance']);
            if ($gross > 999999999999) {
                throw ValidationException::withMessages(['basic_salary' => 'The total exceeds the supported amount.']);
            }
            unset($data['employee_id']);
            SalaryStructure::updateOrCreate(['school_id' => $schoolId, 'user_id' => $employee->user_id], $data + ['is_active' => true]);
            $this->audit($request, 'payroll.salary_configured', 'employee_profile', $employee->id);
        });

        return back()->with('success', 'Salary structure saved. Existing payroll drafts and paid records have not changed.');
    }

    public function createPeriod(Request $request)
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m', 'before_or_equal:'.now()->format('Y-m')]]);
        $month = CarbonImmutable::createFromFormat('!Y-m', $data['month']);
        $schoolId = $request->user()->school_id;
        DB::transaction(function () use ($request, $schoolId, $month) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            if (PayrollPeriod::where('school_id', $schoolId)->where('start_date', '<=', $month->endOfMonth()->toDateString())
                ->where('end_date', '>=', $month->startOfMonth()->toDateString())->exists()) {
                throw ValidationException::withMessages(['month' => 'A payroll period already overlaps this month.']);
            }
            $period = PayrollPeriod::create(['school_id' => $schoolId, 'period_label' => $month->format('F Y'),
                'start_date' => $month->startOfMonth()->toDateString(), 'end_date' => $month->endOfMonth()->toDateString(),
                'status' => 'open', 'created_by' => $request->user()->id]);
            $this->audit($request, 'payroll.period_created', 'payroll_period', $period->id);
        });
        return back()->with('success', 'Monthly payroll period created.');
    }

    public function generate(Request $request, int $id)
    {
        $schoolId = $request->user()->school_id;
        DB::transaction(function () use ($request, $schoolId, $id) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $period = PayrollPeriod::where('school_id', $schoolId)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($period->status === 'open', 409, 'Period is already processed.');
            if ($period->items()->exists()) {
                throw ValidationException::withMessages(['period' => 'A payroll snapshot already exists. Existing amounts cannot be regenerated.']);
            }
            // This workflow snapshots configured full-month amounts. No guessed
            // statutory tax, leave deductions, overtime or prorating.
            $employees = $this->eligibleEmployees($schoolId)->with(['salaryStructure' => fn ($q) => $q->where('school_id', $schoolId)->where('is_active', true)])->get();
            if ($employees->isEmpty() || $employees->contains(fn ($employee) => ! $employee->salaryStructure)) {
                throw ValidationException::withMessages(['period' => 'Configure an active salary structure for every eligible employee before generating payroll.']);
            }
            foreach ($employees as $employee) {
                // Refuse ambiguous partial-month employment instead of silently
                // paying a whole month or guessing a prorating policy.
                if (($employee->date_joined && $employee->date_joined->gt($period->start_date))
                    || ($employee->contract_end && $employee->contract_end->lt($period->end_date))) {
                    throw ValidationException::withMessages(['period' => 'A partial-month employment needs an approved payroll calculation outside this full-month workflow.']);
                }
                $salary = $employee->salaryStructure;
                $gross = $this->minor($salary->basic_salary) + $this->minor($salary->housing_allowance) + $this->minor($salary->transport_allowance) + $this->minor($salary->other_allowance);
                $rate = $this->minor($salary->tax_rate);
                if ($gross < 0 || $gross > 999999999999 || $rate < 0 || $rate > 10000) {
                    throw ValidationException::withMessages(['period' => 'A configured salary or tax rate is invalid.']);
                }
                $tax = intdiv($gross * $rate + 5000, 10000);
                PayrollItem::create([
                    'school_id' => $schoolId, 'period_id' => $period->id, 'user_id' => $employee->user_id,
                    'gross_salary' => $this->decimal($gross), 'deductions' => '0.00',
                    'tax_amount' => $this->decimal($tax), 'net_salary' => $this->decimal($gross - $tax), 'status' => 'draft',
                ]);
            }
            $this->audit($request, 'payroll.drafts_generated', 'payroll_period', $period->id);
        });

        return back()->with('success', 'Payroll drafts generated from configured full-month amounts. Await school administrator approval.');
    }

    public function approve(Request $request, int $id)
    {
        $this->requireSchoolAdministrator($request);
        $schoolId = $request->user()->school_id;
        DB::transaction(function () use ($request, $schoolId, $id) {
            $period = PayrollPeriod::where('school_id', $schoolId)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($period->status === 'open', 409, 'Period is already processed.');
            $items = $period->items()->where('school_id', $schoolId);
            abort_unless((clone $items)->exists() && ! (clone $items)->where('status', '!=', 'draft')->exists(), 409, 'Generate draft payroll first.');
            $items->update(['status' => 'approved']);
            $period->update(['status' => 'processed']);
            $this->audit($request, 'payroll.period_approved', 'payroll_period', $period->id);
        });
        return back()->with('success', 'Payroll approved for offline payment recording.');
    }

    public function recordPaid(Request $request, int $id)
    {
        $this->requireSchoolAdministrator($request);
        $data = $request->validate(['payment_reference' => ['required', 'string', 'max:100']]);
        $schoolId = $request->user()->school_id;
        DB::transaction(function () use ($request, $schoolId, $id, $data) {
            $pre = PayrollItem::where('school_id', $schoolId)->findOrFail($id);
            $period = PayrollPeriod::where('school_id', $schoolId)->whereKey($pre->period_id)->lockForUpdate()->firstOrFail();
            $item = PayrollItem::where('school_id', $schoolId)->where('period_id', $period->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($item->status === 'paid' && $item->payment_reference === $data['payment_reference']) {
                return;
            }
            abort_unless($period->status === 'processed' && $item->status === 'approved', 409, 'Approve payroll first or check its existing receipt.');
            $item->update(['status' => 'paid', 'paid_at' => now(), 'payment_reference' => $data['payment_reference']]);
            if (! $period->items()->where('school_id', $schoolId)->where('status', '!=', 'paid')->exists()) {
                $period->update(['status' => 'paid']);
            }
            $this->audit($request, 'payroll.offline_payment_recorded', 'payroll_item', $item->id);
        });

        return back()->with('success', 'Offline payroll payment recorded. No money was transferred by the software.');
    }

    public function payslip(Request $request, int $id): View
    {
        $user = $request->user();
        abort_unless($user && $user->school_id && $user->is_active, 403);
        $item = PayrollItem::where('school_id', $user->school_id)
            ->with(['school', 'user', 'period'])
            ->findOrFail($id);
        abort_unless((int) $item->user_id === (int) $user->id || $user->can('payroll.manage'), 403);

        return view('hr.payslip', compact('item'));
    }

    private function requireSchoolAdministrator(Request $request): void
    {
        abort_unless($request->user()->hasAnyRole(['school_admin', 'admin']) && $request->user()->school_id, 403);
    }

    private function minor($amount): int
    {
        $parts = explode('.', (string) $amount, 2);
        return (int) $parts[0] * 100 + (int) str_pad(substr($parts[1] ?? '', 0, 2), 2, '0');
    }

    private function decimal(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function audit(Request $request, string $action, string $type, int $id): void
    {
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => $action, 'entity_type' => $type, 'entity_id' => $id, 'description' => 'School payroll operation recorded.']);
    }
}
