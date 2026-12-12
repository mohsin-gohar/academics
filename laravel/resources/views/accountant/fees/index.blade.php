@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Fee Management</h2>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Invoices</h5>
            <a href="{{ route('accountant.fees.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i> Create Invoice
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Invoice #</th>
                            <th>Student</th>
                            <th>Amount</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $index => $invoice)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $invoice->invoice_number }}</td>
                            <td>{{ $invoice->student->full_name }}</td>
                            <td>{{ number_format($invoice->amount, 2) }}</td>
                            <td>{{ number_format($invoice->payments->sum('amount'), 2) }}</td>
                            <td>{{ number_format($invoice->balance, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ match($invoice->status) { 'unpaid' => 'warning', 'overdue' => 'danger', 'paid' => 'success', default => 'secondary' } }}">
                                    {{ ucfirst($invoice->status) }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('accountant.payment.store', $invoice->id) }}" method="POST" class="d-inline">
                                    @csrf @method('POST')
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-money-bill-wave"></i> Record Payment
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection