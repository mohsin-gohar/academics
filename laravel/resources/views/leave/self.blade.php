@extends('layouts.app')
@section('content')
<h2 class="mb-3">My Leave Requests</h2>
@include('leave.form', ['formAction' => route('leave.submit')])
<div class="card"><div class="card-body"><h3 class="h5">Request history</h3>
<div class="table-responsive"><table class="table"><thead><tr><th>Type</th><th>Dates</th><th>Status</th><th>Decision date</th></tr></thead><tbody>
@forelse($leaveRequests as $leave)<tr><td>{{ $leave->leave_type }}</td><td>{{ $leave->start_date->format('Y-m-d') }} to {{ $leave->end_date->format('Y-m-d') }}</td><td>{{ $leave->status }}</td><td>{{ $leave->decided_at?->format('Y-m-d') ?? '—' }}</td></tr>
@empty<tr><td colspan="4">No requests yet.</td></tr>@endforelse
</tbody></table></div>{{ $leaveRequests->links() }}</div></div>
@endsection
