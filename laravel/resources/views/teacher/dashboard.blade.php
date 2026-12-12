@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Teacher Dashboard</h2>

    <!-- Courses Section -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h4>Assigned Courses</h4>
            @if (empty($courses))
            <p>No courses assigned.</p>
            @else
            <div class="list-group">
                @foreach ($courses as $course)
                <a href="javascript:void(0)" class="list-group-item list-group-item-action">
                    <h5 class="mb-1">{{ $course->course_name }}</h5>
                    <p class="mb-1">{{ $course->course_code }} | {{ optional($course->schedule)->isNotEmpty() ? $course->schedule : 'No schedule' }}</p>
                    <small>Students: {{ optional($course->studentCount ?? 0) }}</small>
                </a>
                @endforeach
            </div>
            @endif
        </div>

        <div class="col-md-6">
            <h4>Recent Assignments</h4>
            @if (empty($assignments))
            <p>No assignments.</p>
            @else
            <div class="list-group">
                @foreach ($assignments as $assignment)
                <a href="javascript:void(0)" class="list-group-item list-group-item-action">
                    <h6 class="mb-1">{{ $assignment->title }}</h6>
                    <p class="mb-1">{{ optional($assignment->due_date)->format('M d, Y') }}</p>
                    <small>Max Score: {{ $assignment->max_score }}</small>
                </a>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    <!-- Attendance Summary -->
    <div class="row mt-4">
        <div class="col-md-12">
            <h4>Attendance Summary</h4>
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
                        @foreach ($attendanceSummary as $studentId => $summary)
                        <tr>
                            <td>{{ optional(Student::where('school_id', $schoolId)->where('id', $studentId)->value('full_name')) }}</td>
                            <td>{{ $summary['present'] }}</td>
                            <td>{{ $summary['absent'] }}</td>
                            <td>{{ $summary['total'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="row mt-4">
        <div class="col-12">
            <a href="javascript:void(0)" onclick="takeAttendance()" class="btn btn-primary">Mark Attendance</a>
            <a href="javascript:void(0)" onclick="createAssignment()" class="btn btn-secondary">Create Assignment</a>
        </div>
    </div>
</div>

<!-- Take Attendance Modal -->
<div class="modal fade" id="attendanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="attendanceForm" action="{{ route('teacher.take-attendance') }}" method="POST">
                @csrf
                <input type="hidden" name="course_id" id="courseId">
                <input type="hidden" name="student_id" id="studentId">
                <input type="hidden" name="date" id="attendanceDate" value="{{ date('Y-m-d') }}">
                <div class="modal-body">
                    <h5>Mark Attendance</h5>
                    <p>Course: <span id="attendanceCourse"></span></p>
                    <p>Student: <span id="attendanceStudent"></span></p>
                    <p>Date: <span id="attendanceDateDisplay">{{ date('M d, Y') }}</span></p>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="present" value="Present" checked>
                        <label class="form-check-label" for="present">Present</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="absent" value="Absent">
                        <label class="form-check-label" for="absent">Absent</label>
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
                <input type="hidden" name="course_id" id="assignmentCourseId">
                <div class="modal-body">
                    <h5>Create Assignment</h5>
                    <p>Course: <span id="assignmentCourse"></span></p>
                    <div class="mb-3">
                        <label>Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Due Date</label>
                        <input type="date" name="due_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Max Score</label>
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

<script>
function takeAttendance() {
    // This would need to be implemented with proper course/student selection
    alert('Take attendance functionality needs course and student selection');
}

function createAssignment() {
    // This would need to be implemented with proper course selection
    $('#assignmentModal').modal('show');
}
</script>