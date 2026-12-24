<x-app-layout title="Payroll">
    <div class="space-y-6 p-3">
        <h2 class="text-2xl font-bold">Payroll &amp; Salary Ledger</h2>
        <p>Full-month payroll snapshots use school-configured salary and deduction rates. This module records offline payments only; it does not transfer funds or calculate statutory tax obligations.</p>
        <div class="bg-white rounded-lg border p-4">
            <h3 class="font-bold text-lg">Salary structures</h3>
            <p class="text-sm text-gray-600">Enter the approved full-month amounts and configured tax percentage. Changes affect future drafts only.</p>
            @forelse($employees as $employee)
                @php($salary = $employee->salaryStructure)
                <details class="border p-3 mt-2 rounded">
                    <summary>{{ $employee->user->full_name }} ({{ $employee->employee_number }}) – {{ $salary?->is_active ? 'Configured' : 'Not configured' }}</summary>
                    <form action="{{ route('hr.payroll.salary') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-3">
                        @csrf
                        <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                        @foreach(['basic_salary' => 'Basic salary (PKR)', 'housing_allowance' => 'Housing allowance (PKR)', 'transport_allowance' => 'Transport allowance (PKR)', 'other_allowance' => 'Other allowance (PKR)', 'tax_rate' => 'Approved tax rate (%)'] as $field => $label)
                            <div><label class="block" for="{{ $field }}-{{ $employee->id }}">{{ $label }}</label>
                            <input class="w-full border rounded p-2" type="number" min="0" max="{{ $field === 'tax_rate' ? '100' : '9999999999.99' }}" step="0.01" id="{{ $field }}-{{ $employee->id }}" name="{{ $field }}" value="{{ $salary?->{$field} ?? ($field === 'basic_salary' || $field === 'tax_rate' ? '' : '0.00') }}" required></div>
                        @endforeach
                        <div class="self-end"><button class="bg-indigo-600 text-white rounded px-3 py-2" type="submit">Save salary</button></div>
                    </form>
                </details>
            @empty
                <p class="text-muted">No active staff profiles. Add employees in HR first.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-lg border p-4">
            <h3 class="font-bold text-lg">Monthly payroll periods</h3>
            <form method="POST" action="{{ route('hr.payroll.period') }}" class="flex flex-wrap gap-3 items-end my-3">
                @csrf
                <div><label for="payroll-month" class="block">Month</label><input type="month" class="border rounded p-2" id="payroll-month" name="month" max="{{ now()->format('Y-m') }}" required></div>
                <button class="bg-indigo-600 text-white rounded px-3 py-2" type="submit">Create period</button>
            </form>
            <div class="overflow-x-auto"><table class="w-full text-left text-sm">
                <thead><tr><th>Period</th><th>Status</th><th>Staff items</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($periods as $period)
                    <tr class="border-t">
                        <td>{{ $period->period_label }}</td><td>{{ ucfirst($period->status) }}</td><td>{{ $period->items_count }}</td>
                        <td class="py-2">
                            @if($period->status === 'open' && $period->items_count === 0)
                                <form method="POST" action="{{ route('hr.payroll.generate', $period->id) }}">
                                    @csrf <button type="submit" class="border rounded px-3 py-2">Generate full-month drafts</button>
                                </form>
                            @elseif($period->status === 'open' && auth()->user()->hasAnyRole(['school_admin','admin']))
                                <form method="POST" action="{{ route('hr.payroll.approve', $period->id) }}">
                                    @csrf <button type="submit" class="border rounded px-3 py-2">Approve reviewed drafts</button>
                                </form>
                            @elseif($period->status === 'open')
                                Awaiting school administrator approval
                            @else
                                {{ $period->status === 'paid' ? 'All offline receipts recorded' : 'Ready for approved offline receipts' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No monthly payroll periods yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        <div class="bg-white rounded-lg border p-4">
            <h3 class="font-bold text-lg">Payroll records</h3>
            <p>Recorded net payments: <strong>PKR {{ number_format($totalNet, 2) }}</strong></p>
            <div class="overflow-x-auto"><table class="w-full text-left text-sm">
                <thead><tr><th>Period</th><th>Staff</th><th>Gross (PKR)</th><th>Configured tax (PKR)</th><th>Net (PKR)</th><th>Status / receipt</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($payrollItems as $pi)
                    <tr class="border-t">
                        <td>{{ $pi->period?->period_label ?? 'Unavailable' }}</td>
                        <td>{{ $pi->user?->full_name ?? 'Unavailable' }}</td>
                        <td>{{ number_format($pi->gross_salary, 2) }}</td>
                        <td>{{ number_format($pi->tax_amount, 2) }}</td>
                        <td>{{ number_format($pi->net_salary, 2) }}</td>
                        <td>{{ ucfirst($pi->status) }} @if($pi->payment_reference)<br>{{ $pi->payment_reference }} @endif</td>
                        <td class="py-2">
                            @if($pi->status === 'approved' && auth()->user()->hasAnyRole(['school_admin','admin']))
                                <form method="POST" action="{{ route('hr.payroll.record-paid', $pi->id) }}">
                                    @csrf <label class="block" for="payment-ref-{{ $pi->id }}">Offline receipt reference</label>
                                    <input id="payment-ref-{{ $pi->id }}" name="payment_reference" type="text" maxlength="100" required class="border rounded p-1">
                                    <button type="submit" class="border rounded px-2 py-1">Record paid</button>
                                </form>
                            @elseif($pi->status === 'paid')
                                {{ $pi->paid_at?->format('Y-m-d H:i') }}
                            @endif
                        </td>
                    </tr>
                    @empty
                        <tr><td colspan="7">No payroll records processed yet.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            {{ $payrollItems->links() }}
        </div>
    </div>
</x-app-layout>
