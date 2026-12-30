@extends('layouts.app')
@section('title', 'Edit Course')

@section('content')
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Edit Course</h2>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Course Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('teacher.courses.update', $course->id) }}" class="row g-3">
                @csrf @method('PUT')
                <div class="col-md-4">
                    <label for="course_code" class="form-label fw-semibold">Course Code <span class="text-danger">*</span></label>
                    <input type="text" name="course_code" id="course_code" class="form-control" value="{{ old('course_code', $course->course_code) }}" required>
                </div>
                <div class="col-md-8">
                    <label for="course_name" class="form-label fw-semibold">Course Name <span class="text-danger">*</span></label>
                    <input type="text" name="course_name" id="course_name" class="form-control" value="{{ old('course_name', $course->course_name) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="credits" class="form-label fw-semibold">Credits <span class="text-danger">*</span></label>
                    <input type="number" name="credits" id="credits" class="form-control" min="1" value="{{ old('credits', $course->credits) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="capacity" class="form-label fw-semibold">Capacity <span class="text-danger">*</span></label>
                    <input type="number" name="capacity" id="capacity" class="form-control" min="1" value="{{ old('capacity', $course->capacity) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select name="status" id="status" class="form-select" required>
                        @foreach(['Active','Inactive','Archived'] as $cs)
                            <option value="{{ $cs }}" @selected(old('status', $course->status) === $cs)>{{ $cs }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="instructor_id" class="form-label fw-semibold">Instructor</label>
                    <select name="instructor_id" id="instructor_id" class="form-select">
                        <option value="">Select Instructor</option>
                        @foreach ($teachers ?? [] as $instructor)
                            <option value="{{ $instructor->id }}" @selected(old('instructor_id', $course->instructor_id) == $instructor->id)>{{ $instructor->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="program_id" class="form-label fw-semibold">Program / Track (optional)</label>
                    <select name="program_id" id="program_id" class="form-select">
                        <option value="">— Optional —</option>
                        @foreach ($programs ?? [] as $prog)
                            <option value="{{ $prog->id }}" @selected(old('program_id', $course->program_id) == $prog->id)>{{ $prog->program_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="academic_term_id" class="form-label fw-semibold">Academic Term (optional)</label>
                    <select name="academic_term_id" id="academic_term_id" class="form-select">
                        <option value="">— Optional —</option>
                        @foreach ($terms ?? [] as $term)
                            <option value="{{ $term->id }}" @selected(old('academic_term_id', $course->academic_term_id) == $term->id)>{{ $term->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="start_date" class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="{{ old('start_date', $course->start_date?->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="{{ old('end_date', $course->end_date?->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-4">
                    <label for="schedule" class="form-label fw-semibold">Schedule</label>
                    <input type="text" name="schedule" id="schedule" class="form-control" value="{{ old('schedule', $course->schedule) }}">
                </div>
                <div class="col-12">
                    <label for="description" class="form-label fw-semibold">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="2">{{ old('description', $course->description) }}</textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Update Course</button>
                    <a href="{{ route('teacher.courses.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
