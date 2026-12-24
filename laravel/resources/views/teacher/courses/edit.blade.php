@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Edit Course</h2>

    <div class="card mb-4">
        <div class="card-header">Course Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('teacher.courses.update', $course->id) }}">
                @csrf @method('PUT')


                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="course_code">Course Code <span class="text-danger">*</span></label>
                            <input type="text" name="course_code" id="course_code" class="form-control" value="{{ $course->course_code }}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="course_name">Course Name <span class="text-danger">*</span></label>
                            <input type="text" name="course_name" id="course_name" class="form-control" value="{{ $course->course_name }}" required>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="credits">Credits <span class="text-danger">*</span></label>
                            <input type="number" name="credits" id="credits" class="form-control" min="1" value="{{ $course->credits }}" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="capacity">Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" id="capacity" class="form-control" min="1" value="{{ $course->capacity }}" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="status">Status <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-control" required>
                                <option value="">Select Status</option>
                                <option value="Active" {{ $course->status === 'Active' ? 'selected' : '' }}>Active</option>
                                <option value="Inactive" {{ $course->status === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="Archived" {{ $course->status === 'Archived' ? 'selected' : '' }}>Archived</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea name="description" id="description" class="form-control" rows="3">{{ $course->description }}</textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="schedule">Schedule</label>
                            <input type="text" name="schedule" id="schedule" class="form-control" value="{{ $course->schedule }}">
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="start_date">Start Date <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $course->start_date?->format('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="end_date">End Date <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $course->end_date?->format('Y-m-d') }}" required>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="instructor_id">Instructor</label>
                            <select name="instructor_id" id="instructor_id" class="form-control">
                                <option value="">Select Instructor</option>
                                @foreach (App\Models\User::where('role', 'teacher')->where('school_id', Auth::user()->school_id)->where('is_active', true)->when(Auth::user()->isTeacher(), fn ($q) => $q->whereKey(Auth::id()))->get() as $instructor)
                                    <option value="{{ $instructor->id }}" {{ $course->instructor_id == $instructor->id ? 'selected' : '' }}>{{ $instructor->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Update Course</button>
                <a href="{{ route('teacher.courses.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection