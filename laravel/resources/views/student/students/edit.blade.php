@extends('layouts.app')
@section('title', 'Edit Student')

@section('content')
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Edit Student</h2>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Student Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('student.students.update', $student->id) }}" class="row g-3">
                @csrf @method('PUT')
                <div class="col-md-4">
                    <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" id="full_name" class="form-control" value="{{ old('full_name', $student->full_name) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $student->email) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="phone" class="form-label fw-semibold">Phone</label>
                    <input type="text" name="phone" id="phone" class="form-control" value="{{ old('phone', $student->phone) }}">
                </div>
                <div class="col-md-4">
                    <label for="date_of_birth" class="form-label fw-semibold">Date of Birth</label>
                    <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" value="{{ old('date_of_birth', $student->date_of_birth?->toDateString()) }}">
                </div>
                <div class="col-md-4">
                    <label for="gender" class="form-label fw-semibold">Gender</label>
                    <select name="gender" id="gender" class="form-select">
                        <option value="">Select Gender</option>
                        @foreach(['Male','Female','Other','Prefer not to say'] as $g)
                            <option value="{{ $g }}" @selected(old('gender', $student->gender) === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select name="status" id="status" class="form-select" required>
                        @foreach(['Active','Inactive','Graduated','Suspended'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $student->status) === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="program_id" class="form-label fw-semibold">Program / Stream / Track (optional)</label>
                    <select name="program_id" id="program_id" class="form-select">
                        <option value="">— Optional —</option>
                        @foreach($programs ?? [] as $prog)
                            <option value="{{ $prog->id }}" @selected(old('program_id', $student->program_id) == $prog->id)>{{ $prog->program_code }} — {{ $prog->program_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="current_term_id" class="form-label fw-semibold">Academic Term / Semester / Intake (optional)</label>
                    <select name="current_term_id" id="current_term_id" class="form-select">
                        <option value="">— Optional —</option>
                        @foreach($terms ?? [] as $term)
                            <option value="{{ $term->id }}" @selected(old('current_term_id', $student->current_term_id) == $term->id)>{{ $term->name }} ({{ $term->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label for="address" class="form-label fw-semibold">Address</label>
                    <textarea name="address" id="address" class="form-control" rows="2">{{ old('address', $student->address) }}</textarea>
                </div>
                <div class="col-md-4">
                    <label for="enrollment_date" class="form-label fw-semibold">Enrollment Date</label>
                    <input type="date" name="enrollment_date" id="enrollment_date" class="form-control" value="{{ old('enrollment_date', $student->enrollment_date?->toDateString()) }}">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Update Student</button>
                    <a href="{{ route('student.students.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
