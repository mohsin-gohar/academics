@extends('layouts.app')
@section('title', 'Add Student')

@section('content')
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Add Student</h2>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Student Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('student.students.store') }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" id="full_name" value="{{ old('full_name') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="phone" class="form-label fw-semibold">Phone</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label for="date_of_birth" class="form-label fw-semibold">Date of Birth</label>
                    <input type="date" name="date_of_birth" id="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label for="gender" class="form-label fw-semibold">Gender</label>
                    <select name="gender" id="gender" class="form-select">
                        <option value="">Select Gender</option>
                        @foreach(['Male','Female','Other','Prefer not to say'] as $g)
                            <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select name="status" id="status" class="form-select" required>
                        @foreach(['Active','Inactive','Graduated','Suspended'] as $s)
                            <option value="{{ $s }}" @selected(old('status', 'Active') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="program_id" class="form-label fw-semibold">Program / Stream / Track (optional)</label>
                    <select name="program_id" id="program_id" class="form-select">
                        <option value="">— Optional —</option>
                        @foreach($programs ?? [] as $prog)
                            <option value="{{ $prog->id }}" @selected(old('program_id') == $prog->id)>{{ $prog->program_code }} — {{ $prog->program_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="current_term_id" class="form-label fw-semibold">Academic Term / Semester / Intake (optional)</label>
                    <select name="current_term_id" id="current_term_id" class="form-select">
                        <option value="">— Optional —</option>
                        @foreach($terms ?? [] as $term)
                            <option value="{{ $term->id }}" @selected(old('current_term_id', $term->is_current ? $term->id : null) == $term->id)>{{ $term->name }} ({{ $term->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label for="address" class="form-label fw-semibold">Address</label>
                    <textarea name="address" id="address" class="form-control" rows="2">{{ old('address') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label for="enrollment_date" class="form-label fw-semibold">Enrollment Date <span class="text-danger">*</span></label>
                    <input type="date" name="enrollment_date" id="enrollment_date" class="form-control" required value="{{ old('enrollment_date', today()->toDateString()) }}">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Create Student</button>
                    <a href="{{ route('student.students.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
