@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Grades</h2>
    <form method="GET" action="{{ route('parent.grades') }}" class="mb-3">
        <label for="selected-student">Child</label>
        <select id="selected-student" name="student" class="form-select">
            @foreach($linkedStudents as $child)<option value="{{ $child->id }}" @selected($studentId == $child->id)>{{ $child->full_name }}</option>@endforeach
        </select>
        <button class="btn btn-primary mt-2" type="submit">View</button>
    </form>

    @if (empty($gradesData['grades']))
    <p>No grades recorded for this student.</p>
    @else
    <div class="table-responsive">
        <table class="table table-hover small">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Grade</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($gradesData['grades'] as $grade)
                <tr>
                    <td>{{ $grade->subject?->subject_name ?? 'N/A' }}</td>
                    <td>{{ $grade->grade_letter ?? $grade->grade ?? 'N/A' }}</td>
                    <td>{{ optional($grade->created_at)->format('M d, Y') }}</td>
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