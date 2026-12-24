@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Teacher Dashboard</h2>

    <!-- Courses Section -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h3 class="h4">Assigned Courses</h3>
            @if ($courses->isEmpty())
            <p>No courses assigned.</p>
            @else
            <div class="list-group">
                @foreach ($courses as $course)
                <div class="list-group-item">
                    <h4 class="h5 mb-1">{{ $course->course_name }}</h4>
                    <p class="mb-1">{{ $course->course_code }} | {{ $course->schedule ?: 'No schedule' }}</p>
                    <small>Students: {{ $course->students->count() }}</small>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        <div class="col-md-6">
            <h3 class="h4">Recent Assignments</h3>
            @if ($assignments->isEmpty())
            <p>No assignments.</p>
            @else
            <div class="list-group">
                @foreach ($assignments as $assignment)
                <div class="list-group-item">
                    <h4 class="h6 mb-1">{{ $assignment->title }}</h4>
                    <p class="mb-1">{{ optional($assignment->due_date)->format('M d, Y') }}</p>
                    <small>Max Score: {{ $assignment->max_score }}</small>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    <!-- Attendance Summary -->
    <div class="row mt-4">
        <div class="col-md-12">
            <h3 class="h4">Attendance Summary</h3>
            <div class="table-responsive">
                <table class="table table-hover small">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attendanceSummary as $studentId => $summary)
                        <tr>
                            <td>{{ $studentNames[$studentId] ?? 'Unknown' }}</td>
                            <td>{{ $summary['present'] }}</td>
                            <td>{{ $summary['absent'] }}</td>
                            <td>{{ $summary['total'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-muted">No attendance recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="row mt-4">
        <div class="col-12">
            <button type="button" data-action="open-attendance-modal" class="btn btn-primary">Mark Attendance</button>
            <button type="button" data-action="open-assignment-modal" class="btn btn-secondary">Create Assignment</button>
        </div>
    </div>
</div>

<!-- Take Attendance Modal -->
<div class="modal fade" id="attendanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="attendanceForm" action="{{ route('teacher.take-attendance') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <h4 class="h5">Mark Attendance</h4>
                    <div class="mb-3">
                        <label class="form-label">Course</label>
                        <select name="course_id" id="attendanceCourse" class="form-select" required>
                            @foreach ($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->course_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Student</label>
                        <select name="student_id" id="attendanceStudent" class="form-select" required>
                            @foreach ($courses as $course)
                                @foreach ($course->students as $student)
                                <option value="{{ $student->id }}" data-course="{{ $course->id }}">{{ $student->full_name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                            <option value="late">Late</option>
                            <option value="excused">Excused</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Save Attendance</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Assignment Modal -->
<div class="modal fade" id="assignmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="assignmentForm" action="{{ route('teacher.assignment-create') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <h4 class="h5">Create Assignment</h4>
                    <div class="mb-3">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-select" required>
                            @foreach ($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->course_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Score</label>
                        <input type="number" name="max_score" class="form-control" min="0.01" step="0.01" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Create Assignment</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script nonce="{{ \App\Support\Csp::nonce() }}">
document.querySelector('[data-action="open-attendance-modal"]')?.addEventListener('click', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('attendanceModal')).show();
});

document.querySelector('[data-action="open-assignment-modal"]')?.addEventListener('click', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('assignmentModal')).show();
});

// Keep the student dropdown limited to students enrolled in the selected course.
document.getElementById('attendanceCourse')?.addEventListener('change', function () {
    const courseId = this.value;
    const studentSelect = document.getElementById('attendanceStudent');
    Array.from(studentSelect.options).forEach(function (option) {
        const matches = !courseId || option.dataset.course === courseId;
        option.hidden = !matches;
        option.disabled = !matches;
        if (matches && !studentSelect.value) {
            studentSelect.value = option.value;
        }
    });
});
</script>
@endsection
