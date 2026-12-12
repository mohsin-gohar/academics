@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Add Employee Profile</h2>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('hr.employees.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Staff Account *</label>
                        <select name="user_id" class="form-select" required>
                            @foreach ($roles as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->full_name }} ({{ $staff->role }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Employee Number *</label>
                        <input type="text" name="employee_number" class="form-control" placeholder="e.g. EMP-2026-001" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">— Select —</option>
                            @foreach ($departments ?? [] as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Designation</label>
                        <select name="designation_id" class="form-select">
                            <option value="">— Select —</option>
                            @foreach ($designations ?? [] as $desig)
                                <option value="{{ $desig->id }}">{{ $desig->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date Joined</label>
                        <input type="date" name="date_joined" value="{{ now()->toDateString() }}" class="form-control">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Employee</button>
                    <a href="{{ route('hr.employees') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
