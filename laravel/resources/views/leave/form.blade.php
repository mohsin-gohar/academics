<div class="card mb-4"><div class="card-body">
    <h3 class="h5">Submit a leave request</h3>
    <form method="POST" action="{{ $formAction }}">
        @csrf
        @if(isset($childId))<input type="hidden" name="student_id" value="{{ $childId }}">@endif
        <div class="row g-3">
            <div class="col-md-4"><label for="leave-type" class="form-label">Type</label><select id="leave-type" name="leave_type" required class="form-select">
                @foreach(\App\Models\LeaveRequest::TYPES as $type)<option @selected(old('leave_type') === $type)>{{ $type }}</option>@endforeach
            </select></div>
            <div class="col-md-4"><label for="leave-start" class="form-label">Start date</label><input id="leave-start" type="date" name="start_date" value="{{ old('start_date') }}" required class="form-control"></div>
            <div class="col-md-4"><label for="leave-end" class="form-label">End date</label><input id="leave-end" type="date" name="end_date" value="{{ old('end_date') }}" required class="form-control"></div>
            <div class="col-12"><label for="leave-reason" class="form-label">Reason (only information needed for review)</label><textarea id="leave-reason" name="reason" maxlength="1000" required class="form-control">{{ old('reason') }}</textarea></div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Submit request</button>
    </form>
</div></div>
