@extends('layouts.app')
@section('title', 'Edit Expense')

@section('content')
@php $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school); @endphp
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Edit Expense</h2>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Expense Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('principal.expenses.update', $expense->id) }}" class="row g-3">
                @csrf @method('PUT')
                <div class="col-md-6">
                    <label for="title" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $expense->title) }}" required>
                </div>
                <div class="col-md-6">
                    <label for="category" class="form-label fw-semibold">Category</label>
                    <input type="text" name="category" id="category" class="form-control" value="{{ old('category', $expense->category) }}">
                </div>
                <div class="col-md-4">
                    <label for="amount" class="form-label fw-semibold">Amount ({{ $currency }}) <span class="text-danger">*</span></label>
                    <input type="number" name="amount" id="amount" class="form-control" min="0.01" step="0.01" value="{{ old('amount', $expense->amount) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="expense_date" class="form-label fw-semibold">Expense Date <span class="text-danger">*</span></label>
                    <input type="date" name="expense_date" id="expense_date" class="form-control" value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                    <select name="payment_method" id="payment_method" class="form-select" required>
                        <option value="">Select Method</option>
                        <option value="cash" @selected(old('payment_method', $expense->payment_method) === 'cash')>Cash</option>
                        <option value="bank" @selected(old('payment_method', $expense->payment_method) === 'bank')>Bank Transfer</option>
                        <option value="cheque" @selected(old('payment_method', $expense->payment_method) === 'cheque')>Cheque</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label for="description" class="form-label fw-semibold">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="3">{{ old('description', $expense->description) }}</textarea>
                </div>
                <div class="col-md-4">
                    <label for="reference" class="form-label fw-semibold">Reference</label>
                    <input type="text" name="reference" id="reference" class="form-control" value="{{ old('reference', $expense->reference) }}">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Update Expense</button>
                    <a href="{{ route('principal.expenses') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
