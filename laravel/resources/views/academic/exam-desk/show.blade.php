<x-app-layout title="Examination results">
    <h2 class="text-2xl font-bold">{{ $exam->title }}</h2>
    <p>{{ $exam->classModel->class_name }} · {{ $exam->subject->subject_name }} · {{ $exam->exam_date }} · {{ $exam->max_marks }} maximum · {{ $exam->status }}</p>
    <a href="{{ route('academic.exam-desk.index') }}">Back to examinations</a>
    <p>Enter measured marks, or explicitly mark absent. Leave the grade blank to calculate it from the school's grading scale. A recorded grade is retained when published; the grading policy and credit basis are frozen at publication.</p>
    @foreach($results as $result)
        <section class="bg-white p-4 my-4 rounded-lg">
            <h3>{{ $result->student->full_name }} ({{ $result->student->student_number }})</h3>
            @if($exam->status === 'Scheduled' && !$result->published)
                <form class="grid gap-2" method="POST" action="{{ route('academic.exam-desk.record',[$exam->id,$result->id]) }}">@csrf
                    <label for="outcome-{{ $result->id }}">Outcome</label><select name="outcome_status" id="outcome-{{ $result->id }}" class="form-select" required><option value="marked" @selected($result->outcome_status === 'marked')>Marks recorded</option><option value="absent" @selected($result->outcome_status === 'absent')>Absent (leave marks and grade blank)</option></select>
                    <label for="marks-{{ $result->id }}">Marks</label><input type="number" name="total_marks" id="marks-{{ $result->id }}" step="0.01" min="0" max="{{ $exam->max_marks }}" value="{{ $result->total_marks }}" class="form-control">
                    <label for="grade-{{ $result->id }}">Grade (optional)</label><input name="grade" maxlength="25" id="grade-{{ $result->id }}" value="{{ $result->grade }}" class="form-control">
                    <label for="comments-{{ $result->id }}">Comments</label><textarea name="comments" maxlength="2000" id="comments-{{ $result->id }}" class="form-control">{{ $result->comments }}</textarea>
                    <button class="btn btn-primary">Save draft</button>
                </form>
            @else
                <p>{{ $result->outcome_status }} · {{ $result->total_marks ?? '—' }} · {{ $result->grade ?? '—' }}</p>
            @endif
        </section>
    @endforeach
    {{ $results->links() }}
    @if($exam->status === 'Scheduled' && in_array(auth()->user()->role,['school_admin','admin'],true))
        <form method="POST" action="{{ route('academic.exam-desk.publish',$exam->id) }}">@csrf<p>Publish all results once every roster member has an outcome. Published results cannot be edited.</p><button class="btn btn-success">Publish all results</button></form>
    @endif
</x-app-layout>
