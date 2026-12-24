<x-app-layout title="Course Enrollment">
    <h2 class="text-2xl font-bold mb-4">Course Enrollment</h2>
    <form method="POST" action="{{ route('academic.enrollments.store') }}" class="bg-white p-4 rounded-lg grid gap-3">
        @csrf
        <label for="enroll-course">Course (active only)</label>
        <select id="enroll-course" name="course_id" required class="form-select">
            @foreach($courses as $course)<option value="{{ $course->id }}">{{ $course->course_name }} ({{ $course->course_code }})</option>@endforeach
        </select>
        <label for="enroll-student">Student (active only)</label>
        <select id="enroll-student" name="student_id" required class="form-select">
            @foreach($students as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->student_number }})</option>@endforeach
        </select>
        <label for="enroll-date">Enrollment date</label>
        <input id="enroll-date" name="enrollment_date" type="date" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required class="form-control">
        <button class="btn btn-primary" @disabled($courses->isEmpty() || $students->isEmpty())>Enroll student</button>
    </form>
    <div class="overflow-x-auto mt-4"><table class="table table-hover bg-white"><thead><tr><th>Student</th><th>Course</th><th>Status</th><th>Action</th></tr></thead><tbody>
    @forelse($enrollments as $enrollment)
        <tr><td>{{ $enrollment->student->full_name }}</td><td>{{ $enrollment->course->course_name }}</td><td>{{ $enrollment->status }}</td><td>
            @if($enrollment->status === 'Enrolled')
            <form action="{{ route('academic.enrollments.close', $enrollment->id) }}" method="POST">@csrf
                <label for="status-{{ $enrollment->id }}">Close as</label>
                <select id="status-{{ $enrollment->id }}" name="status"><option>Completed</option><option>Dropped</option><option>Withdrawn</option></select>
                <button class="btn btn-outline-primary">Close enrollment</button>
            </form>
            @endif
        </td></tr>
    @empty<tr><td colspan="4">No enrollments yet.</td></tr>@endforelse
    </tbody></table></div>{{ $enrollments->links() }}
</x-app-layout>
