@extends('layouts.app')

@section('content')
<div class="container-fluid">
    @include('parent.student-picker')
    <h2 class="mt-4">Leave Requests</h2>

    @if ($leaveRequests->isEmpty())
    <p>No leave requests found.</p>
    @else
    <div class="table-responsive">
        <table class="table table-hover small">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Dates</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($leaveRequests as $leave)
                <tr>
                    <td>{{ $leave->leave_type ?? 'N/A' }}</td>
                    <td><span class="badge bg-{{ match(strtolower((string)$leave->status)) { 'approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning', default => 'secondary' } }}">{{ ucfirst($leave->status) }}</span></td>
                    <td>{{ $leave->start_date->format('M d') }} - {{ optional($leave->end_date)->format('M d') }}</td>
                    <td>{{ optional($leave->created_at)->format('M d, Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="mt-3">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
@endsection