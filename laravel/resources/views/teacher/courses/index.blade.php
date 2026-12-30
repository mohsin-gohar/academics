@extends('layouts.app')
@section('title', 'Courses Management')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Courses Management</h2>
        <a href="{{ route('teacher.courses.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i> Add Course</a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-6"><label for="course-search" class="form-label small">Search courses</label><input id="course-search" maxlength="100" type="search" name="q" value="{{ $q ?? '' }}" class="form-control form-control-sm" placeholder="Search course code or name…"></div>
                <div class="col-md-4">
                    <label for="course-status" class="form-label small">Status</label><select id="course-status" name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach(['Active','Inactive','Archived'] as $cs)
                            <option value="{{ $cs }}" @selected(($status ?? '') === $cs)>{{ $cs }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Filter</button><a href="{{ route('teacher.courses.index') }}" class="btn btn-outline-secondary btn-sm w-100 mt-1">Clear</a></div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <p class="mb-2">{{ $courses->total() }} matching {{ \Illuminate\Support\Str::plural('course', $courses->total()) }}</p>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Code</th><th>Course Name</th><th>Instructor</th><th>Program / Term</th><th>Credits</th><th>Enrollment / Capacity</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($courses as $course)
                        <tr>
                            <td>{{ $courses->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $course->course_code }}</td>
                            <td>{{ $course->course_name }}</td>
                            <td>{{ $course->instructor?->full_name ?? '—' }}</td>
                            <td class="small">{{ $course->program?->program_code ?? '—' }} @if($course->academicTerm) · {{ $course->academicTerm->name }} @endif</td>
                            <td>{{ $course->credits }}</td>
                            <td>{{ $course->active_enrollments_count }} / {{ $course->capacity }}<br>
                                <span class="text-sm">{{ max(0, $course->capacity - $course->active_enrollments_count) }} seats available</span>
                                @if($course->active_enrollments_count > $course->capacity)
                                    <span class="text-red-700 block text-sm">Over capacity</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $course->status === 'Active' ? 'success' : 'danger' }}">
                                    {{ ucfirst($course->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('teacher.courses.edit', $course->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('teacher.courses.destroy', $course->id) }}" method="POST" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete only an unused course? Archive courses with academic history instead.')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No courses match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $courses->links() }}</div>
        </div>
    </div>
</div>
@endsection
