@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Fees</h2>
    <form method="GET" action="{{ route('parent.fees') }}" class="mb-3">
        <label for="fee-student">Child</label>
        <select id="fee-student" name="student" class="form-select">
            @foreach($linkedStudents as $child)<option value="{{ $child->id }}" @selected($studentId == $child->id)>{{ $child->full_name }}</option>@endforeach
        </select>
        <button class="btn btn-primary mt-2" type="submit">View fees</button>
    </form>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Balance</h5>
                    <p>Unpaid: PKR {{ number_format($invoiceData['totalUnpaid'] ?? 0, 2) }}</p>
                    <p>Paid: PKR {{ number_format($invoiceData['totalPaid'] ?? 0, 2) }}</p>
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
                            <th>Due Date</th><th>Voucher</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoiceData['invoices'] ?? collect() as $invoice)
                        <tr>
                            <td>{{ $invoice->invoice_number }}</td>
                            <td>{{ number_format($invoice->amount, 2) }}</td>
                            <td><span class="badge bg-{{ match($invoice->status) { 'unpaid' => 'danger', 'overdue' => 'warning', 'paid' => 'success', default => 'secondary' } }}">{{ ucfirst($invoice->status) }}</span></td>
                            <td>{{ $invoice->due_date?->format('M d, Y') }}</td><td>@if(in_array($invoice->status,['unpaid','overdue','paid'],true))<a href="{{ route('fee-documents.voucher',$invoice->id) }}">Print voucher</a>@endif</td>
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