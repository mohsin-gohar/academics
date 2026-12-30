@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Students Management</h2>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Student List</h5>
            <a href="{{ route('student.students.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i> Add Student
            </a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('student.students.index') }}" class="mb-3 flex flex-wrap items-end gap-3">
                <div>
                    <label for="student-search" class="block font-medium">Search students</label>
                    <input id="student-search" name="q" type="search" maxlength="100" value="{{ $q }}" placeholder="Name, number or email" class="form-control" >
                </div>
                <div>
                    <label for="student-status" class="block font-medium">Status</label>
                    <select id="student-status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach(['Active','Inactive','Graduated','Suspended'] as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('student.students.index') }}" class="btn btn-outline-secondary">Clear</a>
            </form>
            <p class="mb-2">{{ $students->total() }} matching {{ \Illuminate\Support\Str::plural('student', $students->total()) }}</p>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Number</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $index => $student)
                        <tr>
                            <td>{{ $students->firstItem() + $index }}</td>
                            <td>{{ $student->student_number }}</td>
                            <td>{{ $student->full_name }}</td>
                            <td>{{ $student->email ?: '—' }}</td>
                            <td>{{ $student->phone ?? '—' }}</td>
                            <td>
                                <span class="badge bg-{{ $student->status === 'Active' ? 'success' : 'danger' }}">
                                    {{ ucfirst($student->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('student.students.edit', $student->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('student.students.destroy', $student->id) }}" method="POST" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this student only if no school history exists? For existing records, change status to Inactive instead.')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7">No students match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $students->links() }}</div>
        </div>
    </div>
</div>
@endsection