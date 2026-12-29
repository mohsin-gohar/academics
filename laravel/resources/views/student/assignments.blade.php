@extends('layouts.app')
@section('content')
<h2>My assignments &amp; projects</h2>
<p class="text-muted">Your course assignments with text hand-in and released grades. Tasks are separate and do not award marks.</p>
@forelse($assignments as $assignment)
@php($submission = $assignment->textSubmissions->first())
@php($mark = $assignment->marks->first())
<div class="card mb-3"><div class="card-body">
<h3 class="h5">{{ $assignment->title }} <span class="badge text-bg-light">{{ ucfirst($assignment->assessment_type) }}</span></h3>
<p class="text-muted">{{ $assignment->course->course_name }} · Due {{ $assignment->due_date?->format('Y-m-d') }} · {{ $assignment->max_marks }} marks</p>
<p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $assignment->description }}</p>
@if($submission)
    <p class="fw-semibold">Submitted {{ $submission->submitted_at?->format('Y-m-d H:i') }}</p>
    <p class="border rounded p-2" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $submission->answer }}</p>
    @if($submission->released_at)<p class="text-success fw-semibold">Released grade: {{ $mark?->marks_obtained !== null ? $mark->marks_obtained.' / '.$assignment->max_marks : 'Unavailable' }}</p><p style="overflow-wrap:anywhere">Feedback: {{ $mark?->remarks ?: 'No feedback recorded.' }}</p>
    @else <p class="text-muted">Awaiting teacher review</p> @endif
@elseif($courses->contains($assignment->course_id) && $assignment->due_date && !$assignment->due_date->lt(today()))
<form method="POST" action="{{ route('student.assignments.submit',$assignment->id) }}">@csrf
    <label for="answer-{{ $assignment->id }}">Your text answer</label><textarea name="answer" id="answer-{{ $assignment->id }}" rows="5" maxlength="10000" required class="form-control mb-2"></textarea>
    <p class="small text-muted">You can submit once. Check your answer before handing it in.</p><button class="btn btn-primary">{{ $assignment->assessment_type === 'project' ? 'Submit project' : 'Submit assignment' }}</button>
</form>
@else <p class="text-muted">Submission closed.</p> @endif
</div></div>
@empty <p class="text-muted">No online text assignments for your enrolled courses.</p> @endforelse
{{ $assignments->links() }}
@endsection
