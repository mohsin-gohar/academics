@php
    $sid = Auth::user()->school_id;
    $canRun = Auth::user()->can('payroll.manage');
@endphp
<x-app-layout title="Payroll">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Payroll & Salary Ledger</h2>
                <p class="text-sm text-[#667085] mb-0">Salary structures, payroll periods and disbursements.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="px-4 py-2 rounded-lg bg-green-50 text-green-700 text-sm">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="px-4 py-2 rounded-lg bg-red-50 text-red-700 text-sm">{{ $errors->first() }}</div>
        @endif

        @if ($canRun)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-[#E5E8ED]">
                <h3 class="text-base font-bold text-[#14243B] mb-3">Salary Structure</h3>
                <form method="POST" action="{{ route('hr.payroll.structure') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="user_id" class="text-xs font-semibold text-[#667085]">Staff Member</label>
                        <select id="user_id" name="user_id" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm" required>
                            <option value="">— Select staff —</option>
                            @foreach ($staff as $member)
                                <option value="{{ $member->id }}">{{ $member->full_name }} ({{ ucfirst($member->role) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="basic_salary" class="text-xs font-semibold text-[#667085]">Basic Salary</label>
                            <input id="basic_salary" type="number" name="basic_salary" min="0" step="0.01" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm" required>
                        </div>
                        <div>
                            <label for="tax_rate" class="text-xs font-semibold text-[#667085]">Tax Rate %</label>
                            <input id="tax_rate" type="number" name="tax_rate" min="0" max="100" step="0.01" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm" required>
                        </div>
                        <div>
                            <label for="housing_allowance" class="text-xs font-semibold text-[#667085]">Housing Allow.</label>
                            <input id="housing_allowance" type="number" name="housing_allowance" min="0" step="0.01" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm">
                        </div>
                        <div>
                            <label for="transport_allowance" class="text-xs font-semibold text-[#667085]">Transport Allow.</label>
                            <input id="transport_allowance" type="number" name="transport_allowance" min="0" step="0.01" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm">
                        </div>
                        <div>
                            <label for="other_allowance" class="text-xs font-semibold text-[#667085]">Other Allow.</label>
                            <input id="other_allowance" type="number" name="other_allowance" min="0" step="0.01" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm">
                        </div>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#14243B] text-white hover:bg-[#315EAA]">Save Structure</button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm border border-[#E5E8ED]">
                <h3 class="text-base font-bold text-[#14243B] mb-3">New Payroll Period</h3>
                <form method="POST" action="{{ route('hr.payroll.generate') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="period_label" class="text-xs font-semibold text-[#667085]">Label</label>
                        <input id="period_label" type="text" name="period_label" maxlength="60" placeholder="e.g. December 2025" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm" required>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="start_date" class="text-xs font-semibold text-[#667085]">Start Date</label>
                            <input id="start_date" type="date" name="start_date" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm" required>
                        </div>
                        <div>
                            <label for="end_date" class="text-xs font-semibold text-[#667085]">End Date</label>
                            <input id="end_date" type="date" name="end_date" class="w-full px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm" required>
                        </div>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#0F7A76] text-white hover:bg-[#0B615E]">Generate Payroll</button>
                </form>
            </div>
        </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E5E8ED] flex items-center justify-between">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Payroll Periods</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F6F7F9] text-xs uppercase text-[#667085]">
                        <tr>
                            <th class="px-6 py-3">Period</th>
                            <th class="px-6 py-3">Dates</th>
                            <th class="px-6 py-3">Items</th>
                            <th class="px-6 py-3">Status</th>
                            @if ($canRun)<th class="px-6 py-3 text-right">Action</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E8ED]">
                        @forelse ($periods as $period)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-3 font-semibold text-[#14243B]">{{ $period->period_label }}</td>
                            <td class="px-6 py-3 text-[#667085]">{{ optional($period->start_date)->format('M d, Y') }} – {{ optional($period->end_date)->format('M d, Y') }}</td>
                            <td class="px-6 py-3">{{ $period->items_count }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $period->status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ ucfirst($period->status) }}
                                </span>
                            </td>
                            @if ($canRun)
                            <td class="px-6 py-3 text-right">
                                @if ($period->status !== 'paid')
                                <form method="POST" action="{{ route('hr.payroll.pay', $period->id) }}" class="inline"
                                      data-confirm="Mark this period and all of its salary items as paid?">
                                    @csrf
                                    <input type="hidden" name="payment_reference" value="">
                                    <button class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#0F7A76] text-white hover:bg-[#0B615E]">Mark Paid</button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr><td colspan="{{ $canRun ? 5 : 4 }}" class="px-6 py-8 text-center text-[#667085]">No payroll periods yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E5E8ED] flex items-center justify-between">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Salary Ledger</h3>
                <span class="text-sm text-[#667085]">Total Net: <strong class="text-[#0F7A76]">PKR {{ number_format($payrollItems->where('status', 'paid')->sum('net_salary'), 2) }}</strong></span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F6F7F9] text-xs uppercase text-[#667085]">
                        <tr>
                            <th class="px-6 py-3">Staff Member</th>
                            <th class="px-6 py-3">Period</th>
                            <th class="px-6 py-3">Gross</th>
                            <th class="px-6 py-3">Tax</th>
                            <th class="px-6 py-3">Net</th>
                            <th class="px-6 py-3">Reference</th>
                            <th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E8ED]">
                        @forelse($payrollItems as $pi)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-3 font-semibold text-[#14243B]">{{ optional($pi->user)->full_name ?? 'Staff' }}</td>
                            <td class="px-6 py-3 text-[#667085]">{{ optional($pi->period)->period_label }}</td>
                            <td class="px-6 py-3">PKR {{ number_format((float) $pi->gross_salary, 2) }}</td>
                            <td class="px-6 py-3 text-red-600">PKR {{ number_format((float) $pi->tax_amount, 2) }}</td>
                            <td class="px-6 py-3 font-bold text-[#14243B]">PKR {{ number_format((float) $pi->net_salary, 2) }}</td>
                            <td class="px-6 py-3 font-mono text-xs">{{ $pi->payment_reference ?? '—' }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $pi->status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ ucfirst($pi->status) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-6 py-8 text-center text-[#667085]">No payroll records processed yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<div class="my-4">{{ $periods->links() }}</div>
</x-app-layout>
