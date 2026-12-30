@extends('layouts.app')
@section('title', 'Students Directory')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Students Management</h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('student.students.export') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-download me-1"></i> Export CSV</a>
            <a href="{{ route('student.students.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i> Add Student</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="st-q" class="form-label small mb-1">Search</label>
                    <input id="st-q" name="q" type="search" maxlength="100" value="{{ $q ?? '' }}" class="form-control form-control-sm" placeholder="Name, ID number, or email">
                </div>
                <div class="col-md-3">
                    <label for="st-status" class="form-label small mb-1">Status</label>
                    <select id="st-status" name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach(['Active', 'Inactive', 'Graduated', 'Suspended'] as $stStatus)
                            <option value="{{ $stStatus }}" @selected(($status ?? '') === $stStatus)>{{ $stStatus }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="st-program" class="form-label small mb-1">Program / Stream</label>
                    <select id="st-program" name="program_id" class="form-select form-select-sm">
                        <option value="">All Programs</option>
                        @foreach($programs ?? [] as $program)
                            <option value="{{ $program->id }}" @selected(($programId ?? null) == $program->id)>{{ $program->program_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                    <a href="{{ route('student.students.index') }}" class="btn btn-outline-secondary btn-sm w-100 mt-1">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <p class="mb-2">{{ $students->total() }} matching {{ \Illuminate\Support\Str::plural('student', $students->total()) }}</p>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Student Number</th><th>Full Name</th><th>Program</th><th>Email</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                        <tr>
                            <td>{{ $students->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $student->student_number }}</td>
                            <td>{{ $student->full_name }}</td>
                            <td class="small">{{ $student->program?->program_name ?? '—' }}</td>
                            <td class="small">{{ $student->email ?: '—' }}</td>
                            <td><span class="badge bg-{{ $student->status === 'Active' ? 'success' : ($student->status === 'Graduated' ? 'primary' : 'danger') }}">{{ ucfirst($student->status) }}</span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('credentials.transcript', $student->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Printable Transcript / Report Card">Transcript</a>
                                    <a href="{{ route('credentials.id-card', $student->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Printable ID Card">ID Card</a>
                                    <a href="{{ route('student.students.edit', $student->id) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i> Edit</a>
                                    <form action="{{ route('student.students.destroy', $student->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this student only if no school history exists? For existing records, change status to Inactive instead.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No students match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $students->links() }}</div>
        </div>
    </div>
</div>
@endsection
