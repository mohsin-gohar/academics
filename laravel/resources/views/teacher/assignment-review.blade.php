@extends('layouts.app')
@section('content')
<a href="{{ route('teacher.online-assignments.index') }}" class="btn btn-sm btn-outline-secondary mb-3">Back to assignments</a>
<h2>{{ $assignment->title }}</h2>
<p class="text-muted">Due {{ $assignment->due_date?->format('Y-m-d') }} · {{ $assignment->max_marks }} marks</p>
<div class="card mb-3"><div class="card-body"><h3 class="h5">Prompt</h3><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $assignment->description }}</p></div></div>
<div class="card"><div class="card-body"><h3 class="h5">Student submissions</h3>
@forelse($submissions as $submission)
<div class="border rounded p-3 mb-3">
<strong>{{ $submission->student->full_name }}</strong> · {{ $submission->submitted_at?->format('Y-m-d H:i') }}
<p class="border rounded p-2 mt-2" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $submission->answer }}</p>
@if($submission->released_at)
    @php($mark = $marks->get($submission->student_id))
    <p class="text-success fw-semibold">Grade released: {{ $mark?->marks_obtained !== null ? $mark->marks_obtained.' / '.$assignment->max_marks : 'Unavailable' }}</p>
    <p style="overflow-wrap:anywhere">{{ $mark?->remarks ?: 'No feedback recorded.' }}</p>
@else
<form method="POST" action="{{ route('teacher.online-assignments.release',[$assignment->id,$submission->id]) }}">@csrf
    <label for="score-{{ $submission->id }}">Score</label><input id="score-{{ $submission->id }}" name="score" type="number" min="0" max="{{ $assignment->max_marks }}" step=".01" required class="form-control mb-2">
    <label for="feedback-{{ $submission->id }}">Feedback (optional)</label><textarea id="feedback-{{ $submission->id }}" name="feedback" maxlength="255" class="form-control mb-2"></textarea>
    <p class="text-muted small">Grade and feedback are visible to the student immediately upon release. Review the score before confirming.</p>
    <button class="btn btn-success">Release grade</button>
</form>
@endif
</div>
@empty <p class="text-muted">No submissions yet.</p> @endforelse
{{ $submissions->links() }}</div></div>
@endsection
