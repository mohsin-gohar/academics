@extends('layouts.app')
@section('content')
<h2 class="mb-2">HR Organization</h2>
<p class="text-muted">Set up this campus's departments and designations before assigning employee profiles. Archived items retain existing assignments.</p>
<div class="row g-3 mb-4">
<div class="col-lg-6"><div class="card h-100"><div class="card-body"><h3 class="h5">New department</h3>
<form method="POST" action="{{ route('hr.organization.departments.store') }}">@csrf
<label for="department-name" class="form-label">Department name</label><input id="department-name" class="form-control mb-2" name="name" maxlength="100" required>
<label for="department-code" class="form-label">Code (optional)</label><input id="department-code" class="form-control mb-2" name="code" maxlength="20">
<label for="department-description" class="form-label">Description (optional)</label><input id="department-description" class="form-control mb-2" name="description" maxlength="255">
<button class="btn btn-primary">Create department</button>
</form></div></div></div>
<div class="col-lg-6"><div class="card h-100"><div class="card-body"><h3 class="h5">New designation</h3>
<form method="POST" action="{{ route('hr.organization.designations.store') }}">@csrf
<label for="designation-title" class="form-label">Designation title</label><input id="designation-title" class="form-control mb-2" name="title" maxlength="100" required>
<label for="designation-department" class="form-label">Department (optional)</label><select id="designation-department" class="form-select mb-3" name="department_id"><option value="">None</option>@foreach($activeDepartments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>
<button class="btn btn-primary">Create designation</button>
</form></div></div></div>
</div>
<div class="card mb-3"><div class="card-body"><h3 class="h5">Departments</h3>
@forelse($departments as $department)
<details class="border-bottom mb-2 pb-2">
    <summary>{{ $department->name }} · {{ $department->is_active ? 'Active' : 'Archived' }}</summary>
    <form method="POST" action="{{ route('hr.organization.departments.update', $department->id) }}" class="mt-2">@csrf @method('PUT')
        <label class="form-label" for="dept-name-{{ $department->id }}">Name</label><input id="dept-name-{{ $department->id }}" class="form-control mb-2" name="name" value="{{ $department->name }}" required maxlength="100">
        <label class="form-label" for="dept-code-{{ $department->id }}">Code</label><input id="dept-code-{{ $department->id }}" class="form-control mb-2" name="code" value="{{ $department->code }}">
        <label class="form-label" for="dept-description-{{ $department->id }}">Description</label><input id="dept-description-{{ $department->id }}" class="form-control mb-2" name="description" value="{{ $department->description }}">
        <button class="btn btn-sm btn-outline-primary mb-2">Save department</button>
    </form>
    <form method="POST" action="{{ route('hr.organization.departments.status', $department->id) }}">@csrf
        <input type="hidden" name="is_active" value="{{ $department->is_active ? '0' : '1' }}"><button class="btn btn-sm btn-outline-secondary">{{ $department->is_active ? 'Archive' : 'Reactivate' }} department</button>
    </form>
</details>
@empty<p>No departments yet.</p>@endforelse
{{ $departments->links() }}</div></div>
<div class="card mb-3"><div class="card-body"><h3 class="h5">Designations</h3>
@forelse($designations as $designation)
<details class="border-bottom mb-2 pb-2">
    <summary>{{ $designation->title }} · {{ $designation->department?->name ?? ($designation->department_id ? 'Unavailable department' : 'No department') }} · {{ $designation->is_active ? 'Active' : 'Archived' }}</summary>
    <form method="POST" action="{{ route('hr.organization.designations.update', $designation->id) }}" class="mt-2">@csrf @method('PUT')
        <label class="form-label" for="des-title-{{ $designation->id }}">Title</label><input id="des-title-{{ $designation->id }}" class="form-control mb-2" name="title" value="{{ $designation->title }}" required maxlength="100">
        <label class="form-label" for="des-dept-{{ $designation->id }}">Department</label><select id="des-dept-{{ $designation->id }}" class="form-select mb-2" name="department_id"><option value="">None</option>
        @if($designation->department && !$designation->department->is_active)<option value="{{ $designation->department->id }}" selected>{{ $designation->department->name }} (archived)</option>@endif
        @foreach($activeDepartments as $department)<option value="{{ $department->id }}" @selected($designation->department_id === $department->id)>{{ $department->name }}</option>@endforeach</select>
        <button class="btn btn-sm btn-outline-primary mb-2">Save designation</button>
    </form>
    <form method="POST" action="{{ route('hr.organization.designations.status', $designation->id) }}">@csrf<input type="hidden" name="is_active" value="{{ $designation->is_active ? '0' : '1' }}"><button class="btn btn-sm btn-outline-secondary">{{ $designation->is_active ? 'Archive' : 'Reactivate' }} designation</button></form>
</details>
@empty<p>No designations yet.</p>@endforelse
{{ $designations->links() }}</div></div>
@endsection
