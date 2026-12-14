@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
        <div>
            <h2 class="mb-0">Enter Marks — {{ $assessment->title }}</h2>
            <p class="text-muted mb-0">
                {{ optional($assessment->course)->course_code }} — {{ optional($assessment->course)->course_name }}
                &middot; Max marks: <strong>{{ $assessment->max_marks }}</strong>
                &middot; Due: {{ optional($assessment->due_date)->format('M d, Y') ?? '—' }}
            </p>
        </div>
        <a href="{{ route('academic.grades.index') }}" class="btn btn-outline-secondary">Back to Assessments</a>
    </div>

    <div class="card mb-4">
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

            @if ($students->isEmpty())
                <p class="text-muted mb-0">No enrolled students in this course yet.</p>
            @else
            <form method="POST" action="{{ route('academic.grades.save-marks', $assessment->id) }}">
                @csrf
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Student No.</th>
                                <th style="width: 160px;">Marks (0–{{ $assessment->max_marks }})</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $student)
                            @php $mark = $existing->get($student->id); @endphp
                            <tr>
                                <td>{{ $student->full_name }}</td>
                                <td>{{ $student->student_number }}</td>
                                <td>
                                    <input type="number" name="marks[{{ $student->id }}]" class="form-control form-control-sm"
                                           min="0" max="{{ $assessment->max_marks }}" step="0.01"
                                           value="{{ old('marks.' . $student->id, $mark?->marks_obtained) }}">
                                </td>
                                <td>
                                    <input type="text" name="remarks[{{ $student->id }}]" class="form-control form-control-sm"
                                           maxlength="255" value="{{ old('remarks.' . $student->id, $mark?->remarks) }}">
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i> Save Marks
                    </button>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
