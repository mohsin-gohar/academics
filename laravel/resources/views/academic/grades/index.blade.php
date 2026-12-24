@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Assessments &amp; Grades</h2>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h5 mb-0">Assessments</h3>
            <a href="{{ route('academic.grades.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i> New Assessment
            </a>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($assessments->isEmpty())
                <p class="text-muted mb-0">No assessments yet. Create one to start entering marks.</p>
            @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Course</th>
                            <th>Type</th>
                            <th>Max Marks</th>
                            <th>Weight</th>
                            <th>Due Date</th>
                            <th>Marks Entered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assessments as $assessment)
                        <tr>
                            <td>{{ $assessment->title }}</td>
                            <td>{{ optional($assessment->course)->course_code }} — {{ optional($assessment->course)->course_name }}</td>
                            <td>{{ ucfirst($assessment->assessment_type) }}</td>
                            <td>{{ $assessment->max_marks }}</td>
                            <td>{{ $assessment->weight }}</td>
                            <td>{{ optional($assessment->due_date)->format('M d, Y') ?? '—' }}</td>
                            <td>{{ $assessment->marks_count }}</td>
                            <td>
                                <a href="{{ route('academic.grades.enter', $assessment->id) }}" class="btn btn-sm btn-outline-primary">
                                    Enter Marks
                                </a>
                            </td>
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
