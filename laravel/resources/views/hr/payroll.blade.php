@php
    $sid = Auth::user()->school_id;
    $payrollItems = \App\Models\PayrollItem::where('school_id', $sid)->with('user')->latest('id')->get();
    $totalNet = $payrollItems->sum('net_salary');
@endphp
<x-app-layout title="Payroll">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Payroll & Salary Ledger</h2>
                <p class="text-sm text-[#667085] mb-0">Processed monthly salary disbursements and tax deductions.</p>
            </div>
            <div class="bg-white px-4 py-2 rounded-xl border border-[#E5E8ED] text-sm">
                Total Net Disbursed: <strong class="text-[#168F8A]">PKR {{ number_format($totalNet, 0) }}</strong>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F6F7F9] text-xs uppercase text-[#667085]">
                        <tr>
                            <th class="px-6 py-3">Staff Member</th>
                            <th class="px-6 py-3">Gross Salary</th>
                            <th class="px-6 py-3">Tax</th>
                            <th class="px-6 py-3">Net Salary</th>
                            <th class="px-6 py-3">Reference</th>
                            <th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E8ED]">
                        @forelse($payrollItems as $pi)
                        <tr>
                            <td class="px-6 py-3.5 font-semibold text-[#14243B]">{{ optional($pi->user)->full_name ?? 'Staff' }}</td>
                            <td class="px-6 py-3.5">PKR {{ number_format($pi->gross_salary, 0) }}</td>
                            <td class="px-6 py-3.5 text-red-600">PKR {{ number_format($pi->tax_amount, 0) }}</td>
                            <td class="px-6 py-3.5 font-bold text-[#14243B]">PKR {{ number_format($pi->net_salary, 0) }}</td>
                            <td class="px-6 py-3.5 font-mono text-xs">{{ $pi->payment_reference ?? '—' }}</td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">{{ ucfirst($pi->status) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-6 py-6 text-center text-[#667085]">No payroll records processed yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
