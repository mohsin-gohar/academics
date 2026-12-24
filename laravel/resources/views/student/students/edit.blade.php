@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Edit Student</h2>

    <div class="card mb-4">
        <div class="card-header">Student Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('student.students.update', $student->id) }}">
                @csrf @method('PUT')

                <input type="hidden" name="user_id" value="{{ $student->user_id }}">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="full_name">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" id="full_name" class="form-control" value="{{ $student->full_name }}" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="email">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" class="form-control" value="{{ $student->email }}" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" name="phone" id="phone" class="form-control" value="{{ $student->phone }}">
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="date_of_birth">Date of Birth</label>
                            <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" value="{{ $student->date_of_birth?->toDateString() }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <select name="gender" id="gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="Male" {{ $student->gender === 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ $student->gender === 'Female' ? 'selected' : '' }}>Female</option>
                                <option value="Other" {{ $student->gender === 'Other' ? 'selected' : '' }}>Other</option>
                                <option value="Prefer not to say" @selected($student->gender === 'Prefer not to say')>Prefer not to say</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="status">Status <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-control" required>
                                <option value="Active" {{ $student->status === 'Active' ? 'selected' : '' }}>Active</option>
                                <option value="Inactive" {{ $student->status === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="Graduated" @selected($student->status === 'Graduated')>Graduated</option>
                                <option value="Suspended" @selected($student->status === 'Suspended')>Suspended</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea name="address" id="address" class="form-control" rows="3">{{ $student->address }}</textarea>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="enrollment_date">Enrollment Date</label>
                            <input type="date" name="enrollment_date" id="enrollment_date" class="form-control" value="{{ $student->enrollment_date?->toDateString() }}">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Update Student</button>
                <a href="{{ route('student.students.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection