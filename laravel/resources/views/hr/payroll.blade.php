@php $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school); @endphp
<x-app-layout title="Payroll">
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-extrabold text-[#14243B] mb-1">Payroll &amp; Salary Ledger</h2>
            <p class="text-sm text-[#667085] mb-0">Full-month payroll snapshots use configured salary and deduction rates. Offline payment recording only; no bank transfers are executed.</p>
        </div>

        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5">
            <h3 class="text-base font-bold text-[#14243B] mb-1">Salary Structures</h3>
            <p class="text-xs text-[#667085] mb-3">Enter approved full-month amounts ({{ $currency }}) and tax rate (%). Changes apply to future drafts only.</p>
            @forelse($employees as $employee)
                @php($salary = $employee->salaryStructure)
                <details class="border border-[#E5E8ED] rounded-lg p-3 mt-2">
                    <summary class="fw-semibold text-sm cursor-pointer">{{ $employee->user?->full_name ?? 'Staff' }} ({{ $employee->employee_number }}) — <span class="badge bg-{{ $salary?->is_active ? 'success' : 'secondary' }}">{{ $salary?->is_active ? 'Configured' : 'Not configured' }}</span></summary>
                    <form action="{{ route('hr.payroll.salary') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                        @csrf
                        <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                        @foreach(['basic_salary' => "Basic salary ({$currency})", 'housing_allowance' => "Housing allowance ({$currency})", 'transport_allowance' => "Transport allowance ({$currency})", 'other_allowance' => "Other allowance ({$currency})", 'tax_rate' => 'Approved tax rate (%)'] as $field => $label)
                            <div>
                                <label class="form-label small fw-semibold" for="{{ $field }}-{{ $employee->id }}">{{ $label }}</label>
                                <input class="form-control form-control-sm" type="number" min="0" max="{{ $field === 'tax_rate' ? '100' : '9999999999.99' }}" step="0.01" id="{{ $field }}-{{ $employee->id }}" name="{{ $field }}" value="{{ $salary?->{$field} ?? ($field === 'basic_salary' || $field === 'tax_rate' ? '' : '0.00') }}" required>
                            </div>
                        @endforeach
                        <div class="self-end"><button class="btn btn-primary btn-sm" type="submit">Save Salary</button></div>
                    </form>
                </details>
            @empty
                <p class="text-muted small mb-0">No active staff profiles. Add employees in HR first.</p>
            @endforelse
        </section>

        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-4">
            <h3 class="text-base font-bold text-[#14243B] mb-0">Monthly Payroll Periods</h3>
            <form method="POST" action="{{ route('hr.payroll.period') }}" class="flex flex-wrap gap-3 items-end">
                @csrf
                <div><label for="payroll-month" class="form-label small fw-semibold mb-1">Month</label><input type="month" class="form-control form-control-sm" id="payroll-month" name="month" max="{{ now()->format('Y-m') }}" required></div>
                <button class="btn btn-primary btn-sm" type="submit">Create Period</button>
            </form>
            <div class="overflow-x-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Period</th><th>Status</th><th>Staff Items</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse($periods as $period)
                        <tr>
                            <td class="fw-semibold">{{ $period->period_label }}</td>
                            <td><span class="badge bg-{{ $period->status === 'paid' ? 'success' : ($period->status === 'processed' ? 'primary' : 'warning') }}">{{ ucfirst($period->status) }}</span></td>
                            <td>{{ $period->items_count }}</td>
                            <td>
                                @if($period->status === 'open' && $period->items_count === 0)
                                    <form method="POST" action="{{ route('hr.payroll.generate', $period->id) }}">@csrf <button type="submit" class="btn btn-sm btn-outline-primary">Generate Drafts</button></form>
                                @elseif($period->status === 'open' && auth()->user()->hasAnyRole(['school_admin','admin']))
                                    <form method="POST" action="{{ route('hr.payroll.approve', $period->id) }}">@csrf <button type="submit" class="btn btn-sm btn-outline-success">Approve Drafts</button></form>
                                @elseif($period->status === 'open')
                                    <span class="small text-muted">Awaiting administrator approval</span>
                                @else
                                    <span class="small text-muted">{{ $period->status === 'paid' ? 'All offline receipts recorded' : 'Ready for offline receipts' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No monthly payroll periods yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-3">
            <div class="flex flex-wrap justify-between items-center gap-2">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Payroll Records</h3>
                <span class="small">Recorded net payments: <strong>{{ $currency }} {{ number_format($totalNet, 2) }}</strong></span>
            </div>
            <div class="overflow-x-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Period</th><th>Staff</th><th>Gross ({{ $currency }})</th><th>Tax ({{ $currency }})</th><th>Net ({{ $currency }})</th><th>Status</th><th>Action / Payslip</th></tr></thead>
                    <tbody>
                        @forelse($payrollItems as $pi)
                        <tr>
                            <td>{{ $pi->period?->period_label ?? 'Unavailable' }}</td>
                            <td class="fw-semibold">{{ $pi->user?->full_name ?? 'Unavailable' }}</td>
                            <td>{{ number_format($pi->gross_salary, 2) }}</td>
                            <td>{{ number_format($pi->tax_amount, 2) }}</td>
                            <td class="fw-bold">{{ number_format($pi->net_salary, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $pi->status === 'paid' ? 'success' : ($pi->status === 'approved' ? 'primary' : 'secondary') }}">{{ ucfirst($pi->status) }}</span>
                                @if($pi->payment_reference)<br><small class="text-muted">{{ $pi->payment_reference }}</small>@endif
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('hr.payroll.payslip', $pi->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary mb-1">Payslip</a>
                                @if($pi->status === 'approved' && auth()->user()->hasAnyRole(['school_admin','admin']))
                                    <form method="POST" action="{{ route('hr.payroll.record-paid', $pi->id) }}" class="d-flex gap-1 align-items-center">
                                        @csrf
                                        <input id="payment-ref-{{ $pi->id }}" name="payment_reference" type="text" maxlength="100" required class="form-control form-control-sm" style="width:130px;" placeholder="Receipt ref">
                                        <button type="submit" class="btn btn-sm btn-outline-success text-nowrap">Mark Paid</button>
                                    </form>
                                @elseif($pi->status === 'paid')
                                    <div class="small text-muted">{{ $pi->paid_at?->format('Y-m-d') }}</div>
                                @endif
                            </td>
                        </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No payroll records processed yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $payrollItems->links() }}</div>
        </section>
    </div>
</x-app-layout>
