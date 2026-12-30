@php $currency = \App\Services\InstitutionProfile::currency(auth()->user()?->school); @endphp
<x-app-layout title="{{ $manage ? 'Campus fee ledger' : 'My fee statement' }}">
    <div class="space-y-5">
        <div><h2 class="text-2xl font-bold">{{ $manage ? 'Campus fee ledger' : 'My fee statement' }}</h2><p class="text-sm text-slate-600">View recorded offline invoices and receipts. There is no online payment gateway.</p></div>
        <form method="GET" class="flex flex-wrap items-end gap-3 bg-white border border-slate-200 rounded-xl p-4">
            <div><label class="form-label" for="fee-month">Month (optional)</label><input id="fee-month" type="month" name="month" value="{{ $month }}" class="form-control"></div>
            <button class="btn btn-primary">View month</button><a href="{{ $manage ? route('accountant.ledger') : route('student.fees') }}" class="btn btn-outline-secondary">All months</a>
        </form>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white p-4 rounded-xl border border-slate-200"><span class="text-sm">Invoices issued in selection</span><h3 class="text-xl font-bold">{{ $currency }} {{ number_format($invoiced,2) }}</h3></div>
            <div class="bg-white p-4 rounded-xl border border-slate-200"><span class="text-sm">Receipts recorded in selection</span><h3 class="text-xl font-bold text-teal-700">{{ $currency }} {{ number_format($received,2) }}</h3></div>
            <div class="bg-white p-4 rounded-xl border border-slate-200"><span class="text-sm">Current outstanding (all months)</span><h3 class="text-xl font-bold">{{ $currency }} {{ number_format($outstanding,2) }}</h3></div>
        </div>
        <p class="text-xs text-slate-600">Month filters apply to invoice issue dates and payment recording dates. Current outstanding is not a historical closing balance.</p>
        <section class="bg-white rounded-xl border border-slate-200 p-4"><h3 class="font-bold text-lg">Fee vouchers</h3>
            <div class="overflow-x-auto"><table class="table table-sm"><thead><tr>
                <th>Invoice</th>@if($manage)<th>Student</th>@endif<th>Amount</th><th>Receipts</th><th>Remaining</th><th>Due</th><th>State</th><th>Document</th>
            </tr></thead><tbody>
                @forelse($invoices as $invoice)
                <tr><td>{{ $invoice->invoice_number }}<br><small>{{ $invoice->title }}</small></td>@if($manage)<td>{{ $invoice->student?->full_name }}</td>@endif
                    <td>{{ number_format($invoice->amount,2) }}@if((float)($invoice->discount_amount ?? 0) > 0)<br><small class="text-success">-{{ number_format($invoice->discount_amount,2) }} {{ $invoice->discount_reason ?: 'Discount' }}</small>@endif @if($invoice->installments->isNotEmpty())<br><small class="text-muted">{{ $invoice->installments->where('status','paid')->count() }}/{{ $invoice->installments->count() }} inst. paid</small>@endif</td><td>{{ number_format($invoice->payments->sum('amount'),2) }}</td>
                    <td>{{ number_format(in_array($invoice->status,['unpaid','overdue'],true)?$invoice->balance:0,2) }}</td><td>{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td><td>{{ ucfirst($invoice->status) }}</td>
                    <td><a href="{{ route('fee-documents.voucher',$invoice->id) }}" class="btn btn-sm btn-outline-primary">Print voucher</a></td></tr>
                @empty<tr><td colspan="{{ $manage ? 8 : 7 }}">No matching invoices.</td></tr>@endforelse
            </tbody></table></div>{{ $invoices->links() }}
        </section>
        <section class="bg-white rounded-xl border border-slate-200 p-4"><h3 class="font-bold text-lg">Payment receipts</h3>
            <div class="overflow-x-auto"><table class="table table-sm"><thead><tr><th>Receipt</th><th>Invoice</th><th>Date</th><th>Method</th><th>{{ $currency }}</th><th>Document</th></tr></thead><tbody>
                @forelse($receipts as $payment)<tr><td>#{{ $payment->id }}</td><td>{{ $payment->invoice?->invoice_number }}</td><td>{{ $payment->payment_date?->format('d M Y') }}</td><td>{{ ucfirst($payment->method) }}</td><td>{{ number_format($payment->amount,2) }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('fee-documents.receipt',$payment->id) }}">Print receipt</a></td></tr>
                @empty<tr><td colspan="6">No matching recorded payments.</td></tr>@endforelse
            </tbody></table></div>{{ $receipts->links() }}
        </section>
    </div>
</x-app-layout>
