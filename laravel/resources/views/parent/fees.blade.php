@extends('layouts.app')
@section('title', 'Fee Statements')

@section('content')
@php $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school); @endphp
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Fee Statements</h2>
    <form method="GET" action="{{ route('parent.fees') }}" class="card border-0 shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label for="fee-student" class="form-label small fw-semibold mb-1">Child</label>
                <select id="fee-student" name="student" class="form-select">
                    @foreach($linkedStudents as $child)<option value="{{ $child->id }}" @selected($studentId == $child->id)>{{ $child->full_name }}</option>@endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">View fees</button>
        </div>
    </form>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title mb-3">Balance Summary</h5>
                    <p class="mb-2">Unpaid: <strong class="text-danger">{{ $currency }} {{ number_format($invoiceData['totalUnpaid'] ?? 0, 2) }}</strong></p>
                    <p class="mb-0">Paid: <strong class="text-success">{{ $currency }} {{ number_format($invoiceData['totalPaid'] ?? 0, 2) }}</strong></p>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr><th>Invoice #</th><th>Net Amount ({{ $currency }})</th><th>Status</th><th>Due Date</th><th>Voucher</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($invoiceData['invoices'] ?? collect() as $invoice)
                            <tr>
                                <td class="fw-semibold">{{ $invoice->invoice_number }}<br><span class="text-muted fw-normal">{{ $invoice->title }}</span></td>
                                <td>{{ number_format($invoice->net_amount, 2) }}@if((float)($invoice->discount_amount ?? 0) > 0)<br><small class="text-success">-{{ number_format($invoice->discount_amount, 2) }} discount</small>@endif</td>
                                <td><span class="badge bg-{{ match($invoice->status) { 'unpaid' => 'danger', 'overdue' => 'warning', 'paid' => 'success', default => 'secondary' } }}">{{ ucfirst($invoice->status) }}</span></td>
                                <td>{{ $invoice->due_date?->format('M d, Y') ?? '—' }}</td>
                                <td>@if(in_array($invoice->status,['unpaid','overdue','paid'],true))<a href="{{ route('fee-documents.voucher',$invoice->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">Print</a>@endif</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No fee invoices found for this child.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>
</div>
@endsection
