@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">New Assessment</h2>

    <div class="card mb-4">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($courses->isEmpty())
                <p class="text-muted mb-0">No courses are available for you yet. Create or be assigned to a course first.</p>
            @else
            <form method="POST" action="{{ route('academic.grades.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-select" required>
                            <option value="">— Select course —</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>
                                    {{ $course->course_code }} — {{ $course->course_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" maxlength="255" required value="{{ old('title') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Type</label>
                        <select name="assessment_type" class="form-select" required>
                            @foreach (['exam', 'quiz', 'assignment', 'project', 'other'] as $type)
                                <option value="{{ $type }}" @selected(old('assessment_type') === $type)>{{ ucfirst($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Max Marks</label>
                        <input type="number" name="max_marks" class="form-control" min="0.01" max="1000" step="0.01" required value="{{ old('max_marks', 100) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Weight</label>
                        <input type="number" name="weight" class="form-control" min="0.01" max="100" step="0.01" required value="{{ old('weight', 1) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Due Date (optional)</label>
                        <input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Description (optional)</label>
                        <textarea name="description" class="form-control" rows="2" maxlength="2000">{{ old('description') }}</textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Create Assessment
                        </button>
                        <a href="{{ route('academic.grades.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
