@extends('layouts.app')

@section('content')
<div class="container-fluid">
    @include('parent.student-picker')
    <h2 class="mt-4">Attendance</h2>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Summary</h5>
                    <p>Present: {{ $attendanceData->present ?? 0 }}</p>
                    <p>Absent: {{ $attendanceData->absent ?? 0 }}</p>
                    <p>Total: {{ $attendanceData->total ?? 0 }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="table-responsive">
                <table class="table table-hover small">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendanceData->attendances ?? collect() as $att)
                        <tr>
                            <td>{{ $att->attendance_date->format('M d, Y') }}</td>
                            <td><span class="badge bg-{{ $att->status == 'present' ? 'success' : 'danger' }}">{{ ucfirst($att->status) }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
@endsection