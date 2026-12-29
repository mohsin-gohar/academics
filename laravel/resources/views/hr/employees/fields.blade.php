@php($current = $employee ?? null)
<div class="row g-3">
@if(!$current)
    <div class="col-md-6"><label class="form-label" for="staff-account">Staff account</label><select id="staff-account" name="user_id" class="form-select" required><option value="">Select staff</option>
    @foreach($roles as $staff)<option value="{{ $staff->id }}" @selected(old('user_id') == $staff->id)>{{ $staff->full_name }} ({{ $staff->role }})</option>@endforeach
    </select>@if($roles->isEmpty())<p class="small text-muted">Create an active staff account first, or edit an existing profile.</p>@endif</div>
@else
    <div class="col-md-6"><label for="staff-account" class="form-label">Staff account</label><input id="staff-account" class="form-control bg-light" value="{{ $current->user?->full_name }}" disabled></div>
@endif
<div class="col-md-6"><label for="employee-number" class="form-label">Employee number</label><input id="employee-number" class="form-control" name="employee_number" maxlength="50" value="{{ old('employee_number', $current?->employee_number) }}" required></div>
<div class="col-md-6"><label for="employee-department" class="form-label">Department</label><select id="employee-department" class="form-select" name="department_id"><option value="">None</option>
@foreach($departments as $dept)<option value="{{ $dept->id }}" @selected(old('department_id', $current?->department_id) == $dept->id)>{{ $dept->name }}{{ $dept->is_active ? '' : ' (archived)' }}</option>@endforeach
</select></div>
<div class="col-md-6"><label for="employee-designation" class="form-label">Designation</label><select id="employee-designation" class="form-select" name="designation_id"><option value="">None</option>
@foreach($designations as $des)<option value="{{ $des->id }}" @selected(old('designation_id', $current?->designation_id) == $des->id)>{{ $des->title }}{{ $des->is_active ? '' : ' (archived)' }}</option>@endforeach
</select></div>
<div class="col-md-6"><label for="employment-type" class="form-label">Employment type</label><select id="employment-type" class="form-select" name="employment_type">@foreach(['full_time','part_time','contract','intern'] as $type)<option value="{{ $type }}" @selected(old('employment_type', $current?->employment_type ?? 'full_time') === $type)>{{ ucfirst(str_replace('_',' ',$type)) }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="employee-status" class="form-label">Employment status</label><select id="employee-status" class="form-select" name="status">@foreach(['active','on_leave','resigned','terminated'] as $state)<option value="{{ $state }}" @selected(old('status', $current?->status ?? 'active') === $state)>{{ ucfirst(str_replace('_',' ',$state)) }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="date-joined" class="form-label">Date joined</label><input id="date-joined" type="date" class="form-control" name="date_joined" value="{{ old('date_joined',$current?->date_joined?->format('Y-m-d') ?? today()->toDateString()) }}"></div>
<div class="col-md-6"><label for="contract-end" class="form-label">Contract end (optional)</label><input id="contract-end" type="date" class="form-control" name="contract_end" value="{{ old('contract_end',$current?->contract_end?->format('Y-m-d')) }}"></div>
</div>
<p class="small text-muted mt-2">Employment status affects the employee record. Account access is managed separately. <a href="{{ route('hr.organization.index') }}">Manage departments and designations</a>.</p>
