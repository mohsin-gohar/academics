@php
    $sid = Auth::user()->school_id;
    $invoiced = \App\Models\Invoice::where('school_id', $sid)->sum('amount');
    $collected = \App\Models\Payment::where('school_id', $sid)->sum('amount');
    $outstanding = \App\Models\Invoice::outstandingForSchool($sid);
    $todayCollected = \App\Models\Payment::where('school_id', $sid)->whereDate('payment_date', now()->toDateString())->sum('amount');
    $openInvoices = \App\Models\Invoice::where('school_id', $sid)->whereIn('status', ['unpaid', 'overdue'])->with('student')->withSum('payments as paid_total', 'amount')->orderBy('due_date')->limit(8)->get();
@endphp
<x-app-layout title="Finance Desk">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Finance & Fee Collection</h2>
                <p class="text-sm text-[#667085] mb-0">Offline fee ledger (Cash, Bank Transfer, Cheque) and outstanding invoices.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('accountant.finance-desk') }}" class="px-4 py-2 rounded-lg text-sm font-semibold border border-[#E5E8ED] bg-white text-[#14243B]">Open Finance Desk</a>
                <a href="{{ route('accountant.fees.create') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#14243B] text-white">+ New Invoice</a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Total Invoiced</p>
                <h3 class="text-2xl font-extrabold text-[#14243B] mb-0">{{ config('app.fee_currency') }} {{ number_format($invoiced, 2) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Collected</p>
                <h3 class="text-2xl font-extrabold text-[#168F8A] mb-0">{{ config('app.fee_currency') }} {{ number_format($collected, 2) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Outstanding</p>
                <h3 class="text-2xl font-extrabold text-red-600 mb-0">{{ config('app.fee_currency') }} {{ number_format($outstanding, 2) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Today's Collection</p>
                <h3 class="text-2xl font-extrabold text-[#315EAA] mb-0">{{ config('app.fee_currency') }} {{ number_format($todayCollected, 2) }}</h3>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E5E8ED] flex justify-between items-center">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Open & Overdue Invoices</h3>
                <a href="{{ route('accountant.finance-desk') }}" class="text-xs font-semibold text-[#315EAA] hover:underline">Record Payments &rarr;</a>
            </div>
            <div class="divide-y divide-[#E5E8ED]">
                @forelse($openInvoices as $inv)
                <div class="px-6 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-semibold text-[#14243B]">{{ $inv->invoice_number }} &mdash; {{ optional($inv->student)->full_name ?? 'Student' }}</div>
                        <div class="text-xs text-[#667085]">{{ $inv->title }} &middot; Due {{ optional($inv->due_date)->format('M d, Y') ?? $inv->due_date }}</div>
                    </div>
                    <div class="text-right">
                        <div class="font-bold text-[#14243B]">{{ config('app.fee_currency') }} {{ number_format($inv->balance, 2) }}</div>
                        <span class="text-xs font-semibold {{ $inv->status === 'overdue' ? 'text-red-600' : 'text-amber-800' }}">{{ ucfirst($inv->status) }}</span>
                    </div>
                </div>
                @empty
                <div class="px-6 py-6 text-sm text-[#667085] text-center">All invoices are settled.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
