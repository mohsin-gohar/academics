@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Grades — {{ $gradesData['studentName'] ?? '' }}</h2>

    @if (empty($gradesData))
    <p>No student selected.</p>
    @else
    <h3 class="h5 mt-3">Assessment Marks</h3>
    @if (empty($gradesData['marks']) || count($gradesData['marks']) === 0)
    <p class="text-muted">No assessment marks recorded for this student yet.</p>
    @else
    <div class="table-responsive">
        <table class="table table-hover small">
            <thead>
                <tr>
                    <th>Assessment</th>
                    <th>Course</th>
                    <th>Score</th>
                    <th>Percentage</th>
                    <th>Remarks</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($gradesData['marks'] as $mark)
                <tr>
                    <td>{{ $mark->title }}</td>
                    <td>{{ $mark->course_code }} — {{ $mark->course_name }}</td>
                    <td>{{ (float) $mark->marks_obtained }} / {{ (float) $mark->max_marks }}</td>
                    <td>
                        @if ((float) $mark->max_marks > 0)
                            {{ round(((float) $mark->marks_obtained / (float) $mark->max_marks) * 100, 1) }}%
                        @endif
                    </td>
                    <td>{{ $mark->remarks ?? '—' }}</td>
                    <td>{{ optional($mark->graded_at)->format('M d, Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <h3 class="h5 mt-4">Final Grades</h3>
    @if (empty($gradesData['grades']) || count($gradesData['grades']) === 0)
    <p class="text-muted">No final grades recorded for this student yet.</p>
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
                    <td>{{ optional($grade->subject)->name ?? 'N/A' }}</td>
                    <td>{{ $grade->grade_letter ?? $grade->grade ?? 'N/A' }}</td>
                    <td>{{ optional($grade->created_at)->format('M d, Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @endif

    <div class="mt-3">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
@endsection
