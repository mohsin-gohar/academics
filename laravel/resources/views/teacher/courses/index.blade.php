@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Courses Management</h2>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Courses</h5>
            <a href="{{ route('teacher.courses.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i> Add Course
            </a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('teacher.courses.index') }}" class="mb-3 flex flex-wrap items-end gap-3">
                <div>
                    <label for="course-search" class="block font-medium">Search courses</label>
                    <input id="course-search" name="q" type="search" maxlength="100" value="{{ $q }}" placeholder="Course name or code" class="form-control" >
                </div>
                <div>
                    <label for="course-status" class="block font-medium">Status</label>
                    <select id="course-status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach(['Active','Inactive','Archived'] as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('teacher.courses.index') }}" class="btn btn-outline-secondary">Clear</a>
            </form>
            <p class="mb-2">{{ $courses->total() }} matching {{ \Illuminate\Support\Str::plural('course', $courses->total()) }}</p>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Instructor</th>
                            <th>Credits</th>
                            <th>Enrollment / Capacity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($courses as $index => $course)
                        <tr>
                            <td>{{ $courses->firstItem() + $index }}</td>
                            <td>{{ $course->course_code }}</td>
                            <td>{{ $course->course_name }}</td>
                            <td>{{ $course->instructor ? $course->instructor->full_name : '—' }}</td>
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
                        <tr><td colspan="8">No courses match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $courses->links() }}</div>
        </div>
    </div>
</div>
@endsection