@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="h4 fw-bold mt-2 mb-3">Edit Employee Profile</h2>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('hr.employees.update', $employee->id) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Staff Account</label>
                        <input type="text" class="form-control bg-light" value="{{ optional($employee->user)->full_name }} ({{ optional($employee->user)->email }})" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Employee Number *</label>
                        <input type="text" name="employee_number" class="form-control" value="{{ old('employee_number', $employee->employee_number) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">— Select —</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" {{ $employee->department_id == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Designation</label>
                        <select name="designation_id" class="form-select">
                            <option value="">— Select —</option>
                            @foreach ($designations as $designation)
                                <option value="{{ $designation->id }}" {{ $employee->designation_id == $designation->id ? 'selected' : '' }}>{{ $designation->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            @foreach (['active', 'on_leave', 'resigned', 'terminated'] as $st)
                                <option value="{{ $st }}" {{ $employee->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date Joined</label>
                        <input type="date" name="date_joined" class="form-control" value="{{ $employee->date_joined ? \Carbon\Carbon::parse($employee->date_joined)->format('Y-m-d') : '' }}">
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Update Employee</button>
                    <a href="{{ route('hr.employees') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
