<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $payment ? 'Recorded Payment Receipt' : 'Fee Voucher' }} — {{ $invoice->invoice_number }}</title>
<style>
body{font:15px system-ui,sans-serif;color:#14243b;background:#f5f8fa;margin:0;padding:24px}main{max-width:760px;margin:auto;background:white;border:1px solid #cfd9e4;border-radius:12px;padding:30px}h1{font-size:24px;margin:0}h2{font-size:18px}p{line-height:1.4}dl{display:grid;grid-template-columns:1fr 1fr;gap:8px}dt{font-weight:600;color:#526476}dd{margin:0}table{border-collapse:collapse;width:100%}th,td{padding:10px;border-bottom:1px solid #dbe4ee;text-align:left}.sum{font-weight:bold;font-size:20px;margin:20px 0}.print-actions{max-width:760px;margin:0 auto 16px;display:flex;gap:10px}.print-actions button{padding:10px 18px;background:#14243b;color:white;border:0;border-radius:8px}.print-actions a{padding:10px 18px;color:#14243b}.notice{border-top:1px solid #ddd;padding-top:16px;color:#43566a;font-size:13px}@media print{body{background:white;padding:0}.print-actions,.no-print{display:none}main{border:0;padding:0;max-width:100%;box-shadow:none}}@media(max-width:480px){body{padding:8px}main{padding:14px}dl{grid-template-columns:1fr}}
</style></head>
<body>
<div class="print-actions"><button type="button" onclick="window.print()">Print / save as PDF</button><a href="{{ auth()->user()->role==='student'?route('student.fees'):(auth()->user()->role==='parent'?route('parent.fees'):route('accountant.ledger')) }}">Back to statement</a></div>
<main>
<h1>{{ $invoice->school?->school_name }}</h1><p>Campus code: {{ $invoice->school?->school_code }}</p>
<h2>{{ $payment ? 'Recorded Payment Receipt' : 'Fee Voucher' }}</h2>
<dl><dt>Invoice number</dt><dd>{{ $invoice->invoice_number }}</dd><dt>Student</dt><dd>{{ $invoice->student?->full_name }} · {{ $invoice->student?->student_number }}</dd><dt>Fee description</dt><dd>{{ $invoice->title }}</dd>
@if($payment)<dt>Receipt ID</dt><dd>#{{ $payment->id }}</dd><dt>Payment date</dt><dd>{{ $payment->payment_date?->format('d M Y') }}</dd><dt>Offline method</dt><dd>{{ ucfirst($payment->method) }}</dd>
@else<dt>Issue date</dt><dd>{{ $invoice->issued_at?->format('d M Y') ?? 'Not recorded' }}</dd><dt>Due date</dt><dd>{{ $invoice->due_date?->format('d M Y') ?? 'Not recorded' }}</dd><dt>Status</dt><dd>{{ ucfirst($invoice->status) }}</dd>@endif</dl>
@php $currency = \App\Services\InstitutionProfile::currency($invoice->school ?? auth()->user()?->school); @endphp
@if($payment)
    <p class="sum">Recorded payment: {{ $currency }} {{ number_format($payment->amount,2) }}</p>
@else
    <p class="sum">Invoice amount: {{ $currency }} {{ number_format($invoice->amount,2) }}</p>
    @if((float)($invoice->discount_amount ?? 0) > 0)
        <p>Scholarship / Discount ({{ $invoice->discount_reason ?: 'Applied discount' }}): -{{ $currency }} {{ number_format($invoice->discount_amount,2) }}</p>
        <p><strong>Net payable: {{ $currency }} {{ number_format($invoice->net_amount,2) }}</strong></p>
    @endif
    <p>Recorded receipts: {{ $currency }} {{ number_format($invoice->payments->sum('amount'),2) }}</p>
    <p class="sum">Current remaining: {{ $currency }} {{ number_format(in_array($invoice->status,['unpaid','overdue'],true)?$invoice->balance:0,2) }}</p>
    @if($invoice->installments->isNotEmpty())
        <h3>Installment Schedule</h3>
        <table><thead><tr><th>#</th><th>Installment</th><th>Due Date</th><th>Amount ({{ $currency }})</th><th>Status</th></tr></thead><tbody>
            @foreach($invoice->installments as $inst)<tr><td>{{ $inst->installment_number }}</td><td>{{ $inst->title }}</td><td>{{ $inst->due_date?->format('d M Y') }}</td><td>{{ number_format($inst->amount,2) }}</td><td>{{ ucfirst($inst->status) }}</td></tr>@endforeach
        </tbody></table>
    @endif
    <h3>Recorded Receipts</h3>
    <table><thead><tr><th>Date</th><th>Method</th><th>Amount ({{ $currency }})</th><th class="no-print">Receipt</th></tr></thead><tbody>
        @forelse($invoice->payments as $line)<tr><td>{{ $line->payment_date?->format('d M Y') }}</td><td>{{ ucfirst($line->method) }}</td><td>{{ number_format($line->amount,2) }}</td><td class="no-print"><a href="{{ route('fee-documents.receipt',$line->id) }}">#{{ $line->id }}</a></td></tr>@empty<tr><td colspan="4">No recorded receipts on this invoice.</td></tr>@endforelse
    </tbody></table>
@endif
<p class="notice">Generated {{ now()->format('d M Y H:i') }} UTC from the authorized campus ledger. {{ $payment ? 'This receipt records an existing offline payment.' : 'This voucher is a statement of recorded fees, not a payment receipt.' }} No online payment link is provided.</p>
</main></body></html>
