@extends('layouts.app')
@section('title', 'Campus Expenses')

@section('content')
@php $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school); @endphp
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Expenses Management</h2>
        <form method="GET" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                @foreach(['all' => 'All Statuses', 'pending' => 'Pending', 'approved' => 'Approved', 'paid' => 'Paid', 'rejected' => 'Rejected'] as $sKey => $sLabel)
                    <option value="{{ $sKey }}" @selected(($status ?? 'all') === $sKey)>{{ $sLabel }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Recorded Expenses</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Title</th><th>Amount ({{ $currency }})</th><th>Date</th><th>Category</th><th>Method</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($expenses as $expense)
                        <tr>
                            <td>{{ $expenses->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $expense->title }}</td>
                            <td>{{ number_format($expense->amount, 2) }}</td>
                            <td>{{ $expense->expense_date?->format('M d, Y') }}</td>
                            <td>{{ $expense->category ?? '—' }}</td>
                            <td><span class="badge bg-{{ match($expense->payment_method) { 'cash' => 'success', 'bank' => 'info', 'cheque' => 'warning', default => 'secondary' } }}">{{ ucfirst($expense->payment_method) }}</span></td>
                            <td><span class="badge bg-{{ match($expense->status) { 'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'paid' => 'primary', default => 'secondary' } }}">{{ ucfirst($expense->status) }}</span></td>
                            <td class="text-nowrap">
                                @if ($expense->status === 'pending')
                                    <a href="{{ route('principal.expenses.edit', $expense->id) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @can('expenses.approve')
                                    <form action="{{ route('principal.expenses.approve', $expense->id) }}" method="POST" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-success">Approve</button></form>
                                    <form action="{{ route('principal.expenses.reject', $expense->id) }}" method="POST" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-danger">Reject</button></form>
                                    @endcan
                                    <form action="{{ route('principal.expenses.destroy', $expense->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this pending expense?')">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-secondary">Delete</button></form>
                                @elseif ($expense->status === 'approved')
                                    @can('expenses.approve')
                                    <form action="{{ route('principal.expenses.mark-paid', $expense->id) }}" method="POST" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-primary">Mark Paid</button></form>
                                    @endcan
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No expenses match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $expenses->links() }}</div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white fw-bold">Record Expense</div>
        <div class="card-body">
            <form method="POST" action="{{ route('principal.expenses.store') }}" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label for="title" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" value="{{ old('title') }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label for="category" class="form-label fw-semibold">Category</label>
                    <input type="text" name="category" id="category" value="{{ old('category') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label for="amount" class="form-label fw-semibold">Amount ({{ $currency }}) <span class="text-danger">*</span></label>
                    <input type="number" name="amount" id="amount" value="{{ old('amount') }}" class="form-control" min="0.01" step="0.01" required>
                </div>
                <div class="col-md-4">
                    <label for="expense_date" class="form-label fw-semibold">Expense Date <span class="text-danger">*</span></label>
                    <input type="date" name="expense_date" id="expense_date" value="{{ old('expense_date', today()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                    <select name="payment_method" id="payment_method" class="form-select" required>
                        <option value="">Select Method</option>
                        <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                        <option value="bank" @selected(old('payment_method') === 'bank')>Bank Transfer</option>
                        <option value="cheque" @selected(old('payment_method') === 'cheque')>Cheque</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label for="description" class="form-label fw-semibold">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label for="reference" class="form-label fw-semibold">Reference</label>
                    <input type="text" name="reference" id="reference" value="{{ old('reference') }}" class="form-control">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Record Expense</button>
                    <a href="{{ route('principal.expenses') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
