@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Daily Attendance</h2>
    <p class="text-muted">Only recorded days are counted. <a href="{{ route('course-attendance.index') }}">Course / lecture attendance</a> is reported separately.</p>
    <form method="GET" action="{{ route('parent.attendance') }}" class="mb-3">
        <label for="selected-student">Child</label>
        <select id="selected-student" name="student" class="form-select">
            @foreach($linkedStudents as $child)<option value="{{ $child->id }}" @selected($studentId == $child->id)>{{ $child->full_name }}</option>@endforeach
        </select>
        <button class="btn btn-primary mt-2" type="submit">View</button>
    </form>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Summary</h5>
                    <p>Present: {{ $attendanceData['present'] ?? 0 }}</p>
                    <p>Late: {{ $attendanceData['late'] ?? 0 }}</p>
                    <p>Absent: {{ $attendanceData['absent'] ?? 0 }}</p>
                    <p>Excused: {{ $attendanceData['excused'] ?? 0 }}</p>
                    <p>Recorded days: {{ $attendanceData['total'] ?? 0 }}</p>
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
                        @foreach ($attendanceData['attendances'] ?? collect() as $att)
                        <tr>
                            <td>{{ $att->attendance_date->format('M d, Y') }}</td>
                            <td><span class="badge bg-{{ match($att->status) { 'present' => 'success', 'late' => 'warning text-dark', 'absent' => 'danger', default => 'secondary' } }}">{{ ucfirst($att->status) }}</span></td>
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