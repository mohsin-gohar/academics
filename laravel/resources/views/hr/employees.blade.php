@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Employee Management</h2>
            <p class="text-muted small mb-0">Faculty and campus staff profiles, departments, and designations.</p>
        </div>
        <a href="{{ route('hr.employees.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i> Add Employee
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Employee No</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Date Joined</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $index => $employee)
                        <tr>
                            <td class="ps-4">{{ $index + 1 }}</td>
                            <td class="font-monospace small fw-semibold">{{ $employee->employee_number }}</td>
                            <td class="fw-semibold">{{ optional($employee->user)->full_name ?? '—' }}</td>
                            <td class="text-muted small">{{ optional($employee->user)->email ?? '—' }}</td>
                            <td>{{ optional($employee->department)->name ?? '—' }}</td>
                            <td>{{ optional($employee->designation)->title ?? '—' }}</td>
                            <td>{{ $employee->date_joined ? \Carbon\Carbon::parse($employee->date_joined)->format('M d, Y') : '—' }}</td>
                            <td>
                                <span class="badge bg-{{ $employee->status === 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst(str_replace('_', ' ', $employee->status ?? 'active')) }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('hr.employees.edit', $employee->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('hr.employees.destroy', $employee->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Delete this employee profile?" aria-label="Delete employee {{ optional($employee->user)->full_name }}">
                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No employee records found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="my-4">{{ $employees->links() }}</div>
@endsection
