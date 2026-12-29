@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <h2>Teacher Dashboard</h2>
    <x-dashboard-insights :insights="$insights" />
    @forelse($courses as $course)
        <section class="card mb-4">
            <div class="card-body">
                <h3>{{ $course->course_name }} ({{ $course->course_code }})</h3>
                <p>{{ $course->schedule ?: 'Schedule not provided' }} · {{ $course->enrollments->count() }} enrolled students</p>
                @if($course->enrollments->isNotEmpty())
                    <h4>Mark daily attendance</h4>
                    <form method="POST" action="{{ route('teacher.take-attendance') }}" class="row g-2 mb-4">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                        <div class="col-md-4"><label for="attendance-student-{{ $course->id }}">Student</label>
                            <select id="attendance-student-{{ $course->id }}" name="student_id" class="form-select" required>
                                @foreach($course->enrollments as $enrollment)
                                    <option value="{{ $enrollment->student_id }}">{{ $enrollment->student->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3"><label for="attendance-date-{{ $course->id }}">Date</label><input id="attendance-date-{{ $course->id }}" name="date" type="date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control" required></div>
                        <div class="col-md-3"><label for="attendance-status-{{ $course->id }}">Status</label>
                            <select id="attendance-status-{{ $course->id }}" name="status" class="form-select">
                                @foreach(['present','absent','late','excused'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-2 align-self-end"><button class="btn btn-primary" type="submit">Save</button></div>
                    </form>
                @else
                    <p class="text-muted">No students enrolled.</p>
                @endif
                @if($course->status === 'Active' && $course->enrollments->isNotEmpty())
                <h4>Assign a completion task (not graded)</h4>
                <form method="POST" action="{{ route('teacher.task-create') }}" class="row g-2 mb-4">
                    @csrf <input type="hidden" name="course_id" value="{{ $course->id }}">
                    <div class="col-md-4"><label for="task-student-{{ $course->id }}">Student</label><select name="student_id" id="task-student-{{ $course->id }}" class="form-select" required>
                        @foreach($course->enrollments as $enrollment)<option value="{{ $enrollment->student_id }}">{{ $enrollment->student->full_name }}</option>@endforeach
                    </select></div>
                    <div class="col-md-4"><label for="task-title-{{ $course->id }}">Title</label><input id="task-title-{{ $course->id }}" name="title" class="form-control" maxlength="200" required></div>
                    <div class="col-md-4"><label for="task-due-{{ $course->id }}">Due date</label><input id="task-due-{{ $course->id }}" name="due_date" type="date" class="form-control" required></div>
                    <div class="col-md-4"><label for="task-priority-{{ $course->id }}">Priority</label><select id="task-priority-{{ $course->id }}" name="priority" class="form-select"><option>Medium</option><option>Low</option><option>High</option><option>Urgent</option></select></div>
                    <div class="col-md-8"><label for="task-description-{{ $course->id }}">Description</label><textarea id="task-description-{{ $course->id }}" name="description" class="form-control" maxlength="5000"></textarea></div>
                    <div><button class="btn btn-primary">Assign completion task</button></div>
                </form>
                @endif
                <h4>Completion task status</h4>
                <ul class="list-group mb-4">
                    @forelse($tasks->get($course->id, collect()) as $task)
                        <li class="list-group-item">{{ $task->student->full_name }} · {{ $task->title }} · {{ $task->status }}</li>
                    @empty<li class="list-group-item text-muted">No completion tasks for this course.</li>@endforelse
                </ul>
                <h4>Create assignment</h4>
                <form method="POST" action="{{ route('teacher.assignment-create') }}" class="row g-2 mb-4">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $course->id }}">
                    <div class="col-md-6"><label for="assignment-title-{{ $course->id }}">Title</label><input name="title" id="assignment-title-{{ $course->id }}" class="form-control" maxlength="200" required></div>
                    <div class="col-md-3"><label for="assignment-due-{{ $course->id }}">Due date</label><input name="due_date" id="assignment-due-{{ $course->id }}" type="date" class="form-control" required></div>
                    <div class="col-md-3"><label for="assignment-max-{{ $course->id }}">Maximum marks</label><input name="max_score" id="assignment-max-{{ $course->id }}" type="number" min="0.01" step="0.01" value="100" class="form-control" required></div>
                    <div class="col-12"><label for="assignment-description-{{ $course->id }}">Description</label><textarea name="description" id="assignment-description-{{ $course->id }}" maxlength="5000" class="form-control"></textarea></div>
                    <div><button type="submit" class="btn btn-primary">Create assignment</button></div>
                </form>
                <h4>Assignments and grading</h4>
                @forelse($assignments->get($course->id, collect()) as $assignment)
                    <div class="border-top py-3">
                        <strong>{{ $assignment->title }}</strong> · {{ $assignment->max_marks }} marks · due {{ $assignment->due_date?->format('M d, Y') }}
                        @if($assignment->accepts_text_submissions)
                            <a href="{{ route('teacher.online-assignments.show', $assignment->id) }}" class="btn btn-sm btn-outline-primary">Review text submissions</a>
                        @elseif($course->enrollments->isNotEmpty())
                            <form method="POST" action="{{ route('teacher.assignment-submit') }}" class="row g-2 mt-1">
                                @csrf
                                <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
                                <div class="col-md-5"><label for="grade-student-{{ $assignment->id }}">Student</label><select name="student_id" id="grade-student-{{ $assignment->id }}" class="form-select" required>
                                    @foreach($course->enrollments as $enrollment)<option value="{{ $enrollment->student_id }}">{{ $enrollment->student->full_name }}</option>@endforeach
                                </select></div>
                                <div class="col-md-4"><label for="grade-score-{{ $assignment->id }}">Score</label><input id="grade-score-{{ $assignment->id }}" name="score" type="number" min="0" max="{{ $assignment->max_marks }}" step="0.01" class="form-control" required></div>
                                <div class="col-md-3 align-self-end"><button class="btn btn-outline-primary" type="submit">Record grade</button></div>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-muted">No assignments for this course.</p>
                @endforelse
            </div>
        </section>
    @empty
        <p class="text-muted">No courses assigned. Ask your school administrator.</p>
    @endforelse
    <h3>Attendance summary</h3>
    <div class="table-responsive"><table class="table"><thead><tr><th>Student</th><th>Present</th><th>Absent</th><th>Total days</th></tr></thead><tbody>
    @forelse($attendanceSummary as $summary)
        <tr><td>{{ $summary['name'] }}</td><td>{{ $summary['present'] }}</td><td>{{ $summary['absent'] }}</td><td>{{ $summary['total'] }}</td></tr>
    @empty
        <tr><td colspan="4">No assigned students.</td></tr>
    @endforelse
    </tbody></table></div>
</div>
@endsection
