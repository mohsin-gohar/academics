@extends('layouts.app')
@section('title', 'Create Invoice')

@section('content')
@php $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school); @endphp
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Create Invoice</h2>

    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-white fw-bold">Invoice Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('accountant.fees.store') }}">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="student_id" class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                        <select name="student_id" id="student_id" class="form-select" required>
                            <option value="">Select Student</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->full_name }} ({{ $student->student_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="title" class="form-label fw-semibold">Invoice title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}" class="form-control" maxlength="255" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="amount" class="form-label fw-semibold">Amount ({{ $currency }}) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" id="amount" value="{{ old('amount') }}" class="form-control" min="0.01" step="0.01" required>
                    </div>
                    <div class="col-md-6">
                        <label for="due_date" class="form-label fw-semibold">Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" id="due_date" value="{{ old('due_date') }}" class="form-control" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="discount_amount" class="form-label fw-semibold">Scholarship / Discount ({{ $currency }})</label>
                        <input type="number" name="discount_amount" id="discount_amount" class="form-control" min="0" step="0.01" value="{{ old('discount_amount', '0') }}">
                    </div>
                    <div class="col-md-4">
                        <label for="discount_reason" class="form-label fw-semibold">Discount / Scholarship Reason</label>
                        <input type="text" name="discount_reason" id="discount_reason" value="{{ old('discount_reason') }}" class="form-control" maxlength="150" placeholder="e.g. Merit Scholarship / Sibling">
                    </div>
                    <div class="col-md-4">
                        <label for="installments_count" class="form-label fw-semibold">Installment Plan (Monthly)</label>
                        <select name="installments_count" id="installments_count" class="form-select">
                            @for($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" @selected((int) old('installments_count', 1) === $i)>{{ $i === 1 ? 'Single payment' : $i.' monthly installments' }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="notes" class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" id="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">Create Invoice</button>
                <a href="{{ route('accountant.finance-desk') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection