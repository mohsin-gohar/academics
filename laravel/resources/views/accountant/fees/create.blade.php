@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Create Invoice</h2>

    <div class="card mb-4">
        <div class="card-header">Invoice Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('accountant.fees.create') }}">
                @csrf

                <input type="hidden" name="student_id" id="student_id">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="student_name">Student <span class="text-danger">*</span></label>
                            <select name="student_id" id="student_id" class="form-control" onchange="loadStudentDetails(this.value)" required>
                                <option value="">Select Student</option>
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->student_number }})</option>
                                @endforeach
                            </select>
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
                            <label for="due_date">Due Date <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" id="due_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="category">Category</label>
                            <select name="category" id="category" class="form-control">
                                <option value="">Select Category</option>
                                <option value="Tuition">Tuition</option>
                                <option value="Examination">Examination</option>
                                <option value="Library">Library Fee</option>
                                <option value="Transport">Transport Fee</option>
                                <option value="Other">Other</option>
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

                <button type="submit" class="btn btn-primary">Create Invoice</button>
                <a href="{{ route('accountant.dashboard') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>

<script>
function loadStudentDetails(studentId) {
    // Could fetch student details via AJAX if needed
}
</script>
@endsection