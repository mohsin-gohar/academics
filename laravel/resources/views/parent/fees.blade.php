@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Fees</h2>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title h5">Balance</h3>
                    <p>Unpaid: {{ config('app.fee_currency') }} {{ number_format($invoiceData['totalUnpaid'] ?? 0, 2) }}</p>
                    <p>Paid: {{ config('app.fee_currency') }} {{ number_format($invoiceData['totalPaid'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="table-responsive">
                <table class="table table-hover small">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoiceData['invoices'] ?? collect() as $invoice)
                        <tr>
                            <td>{{ $invoice->invoice_number }}</td>
                            <td>{{ number_format($invoice->amount, 2) }}</td>
                            <td><span class="badge bg-{{ match($invoice->status) { 'unpaid' => 'danger', 'overdue' => 'warning', 'paid' => 'success', default => 'secondary' } }}">{{ ucfirst($invoice->status) }}</span></td>
                            <td>{{ $invoice->due_date?->format('M d, Y') ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
@endsection