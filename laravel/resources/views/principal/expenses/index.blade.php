@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Expenses Management</h2>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Expenses</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($expenses as $index => $expense)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $expense->title }}</td>
                            <td>{{ number_format($expense->amount, 2) }}</td>
                            <td>{{ $expense->expense_date->format('M d, Y') }}</td>
                            <td>{{ $expense->category ?? '—' }}</td>
                            <td>
                                <span class="badge bg-{{ match($expense->payment_method) { 'cash' => 'success', 'bank' => 'info', 'cheque' => 'warning', default => 'secondary' } }}">
                                    {{ ucfirst($expense->payment_method) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ match($expense->status) { 'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'paid' => 'secondary', default => 'secondary' } }}">
                                    {{ ucfirst($expense->status) }}
                                </span>
                            </td>
                            <td>
                                @if ($expense->status === 'pending')
                                <div class="d-inline-flex">
                                    <form action="{{ route('principal.expenses.approve', $expense->id) }}" method="POST" class="d-inline">
                                        @csrf @method('POST')
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                    </form>
                                    <form action="{{ route('principal.expenses.reject', $expense->id) }}" method="POST" class="d-inline">
                                        @csrf @method('POST')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </form>
                                </div>
                                @endif
                                @if ($expense->status === 'approved')
                                <button class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-check-circle"></i> Approved
                                </button>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">Record Expense</div>
        <div class="card-body">
            <form method="POST" action="{{ route('principal.expenses.store') }}">
                @csrf

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="title">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="title" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="category">Category</label>
                            <input type="text" name="category" id="category" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="amount">Amount <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="amount" class="form-control" min="0.01" step="0.01" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="expense_date">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" name="expense_date" id="expense_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="payment_method">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method" class="form-control" required>
                                <option value="">Select Method</option>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="reference">Reference</label>
                            <input type="text" name="reference" id="reference" class="form-control">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Record Expense</button>
                <a href="{{ route('principal.dashboard') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
<div class="my-4">{{ $expenses->links() }}</div>
@endsection