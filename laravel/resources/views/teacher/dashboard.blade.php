<x-app-layout title="Teacher Dashboard">
    <h1 class="text-2xl font-bold mb-4">Teacher Dashboard</h1>
    @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
    <h2 class="font-bold">Assigned courses</h2>
    @forelse ($courses as $course)
        <p>{{ $course->course_code }} · {{ $course->course_name }} {{ $course->schedule }}</p>
    @empty
        <p>No courses assigned.</p>
    @endforelse
    @if ($courses->isNotEmpty())
    <form method="post" action="{{ route('teacher.assignment-create') }}" class="grid gap-3 my-5 sm:grid-cols-2 bg-white rounded-xl p-4">
        @csrf
        <label>Course <select class="block w-full" name="course_id" required>
            @foreach ($courses as $course)<option value="{{ $course->id }}">{{ $course->course_name }}</option>@endforeach
        </select></label>
        <label>Assignment title <input class="block w-full border" name="title" required maxlength="200"></label>
        <label>Due date <input class="block w-full border" type="date" name="due_date" required></label>
        <label>Maximum marks <input class="block w-full border" type="number" min="0.01" step="0.01" name="max_score" required></label>
        <label>Description <textarea class="block w-full border" name="description"></textarea></label>
        <button class="bg-blue-900 text-white rounded-lg p-2">Create assignment</button>
    </form>
    @endif
    <h2 id="assignments" class="font-bold">Assignments</h2>
    @foreach ($assignments as $item)
        <p>{{ $item->title }} · {{ $courses->find($item->course_id)?->course_name }} · {{ $item->due_date?->toDateString() }} · {{ $item->max_marks }} marks</p>
    @endforeach
    {{ $assignments->appends(request()->only('page'))->links() }}
    <h2 id="roster" class="font-bold mt-6">Daily attendance and marking</h2>
    @forelse ($roster as $row)
        <article class="my-3 rounded-xl bg-white p-4">
            <h3>{{ $row->student->full_name }} · {{ $row->course->course_name }}</h3>
            <p>{{ $row->student->present }} present / {{ $row->student->absent }} absent</p>
            <form method="post" action="{{ route('teacher.take-attendance') }}" class="flex flex-wrap gap-3 my-3">
                @csrf
                <input type="hidden" name="student_id" value="{{ $row->student_id }}">
                <input type="hidden" name="course_id" value="{{ $row->course_id }}">
                <label>Date <input type="date" name="date" required value="{{ today()->toDateString() }}"></label>
                <label>Status <select name="status" required><option value="">Choose</option><option>Present</option><option>Absent</option><option>Late</option><option>Excused</option></select></label>
                <button class="text-blue-800 underline">Save daily attendance</button>
            </form>
            @if ($assignments->getCollection()->where('course_id', $row->course_id)->isNotEmpty())
            <form method="post" action="{{ route('teacher.assignment-submit') }}" class="flex flex-wrap gap-3">
                @csrf
                <input type="hidden" name="student_id" value="{{ $row->student_id }}">
                <select aria-label="Assignment" class="max-w-full" name="assignment_id" required>
                    @foreach ($assignments->getCollection()->where('course_id', $row->course_id) as $item)
                        <option value="{{ $item->id }}">{{ $item->title }} / {{ $item->max_marks }}</option>
                    @endforeach
                </select>
                <label>Score <input class="border w-24" required name="score" type="number" min="0" step="0.01"></label>
                <button class="text-blue-800 underline">Save score</button>
            </form>
            @endif
        </article>
    @empty
        <p>No active enrollments.</p>
    @endforelse
    {{ $roster->appends(request()->only('assignments'))->links() }}
</x-app-layout>
