@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">My Leave</h2>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Apply for Leave</h5></div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('leave.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Leave Type</label>
                        <select name="leave_type" class="form-select" required>
                            @foreach (['Medical', 'Personal', 'Study', 'Other'] as $type)
                                <option value="{{ $type }}" @selected(old('leave_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" required value="{{ old('start_date') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control" required value="{{ old('end_date') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Reason</label>
                        <textarea name="reason" class="form-control" rows="1" maxlength="2000" required>{{ old('reason') }}</textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i> Submit Request
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">My Leave Requests</h5></div>
        <div class="card-body">
            @if ($requests->isEmpty())
                <p class="text-muted mb-0">You have not requested any leave yet.</p>
            @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Status</th>
                            <th>Decided By</th>
                            <th>Requested On</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $leave)
                        <tr>
                            <td>{{ $leave->leave_type }}</td>
                            <td>{{ optional($leave->start_date)->format('M d, Y') }}</td>
                            <td>{{ optional($leave->end_date)->format('M d, Y') }}</td>
                            <td>
                                <span class="badge bg-{{ match(strtolower((string) $leave->status)) {
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    default => 'warning',
                                } }}">{{ ucfirst($leave->status) }}</span>
                            </td>
                            <td>{{ optional($leave->approvedBy)->full_name ?? '—' }}</td>
                            <td>{{ optional($leave->created_at)->format('M d, Y') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
