@extends('layouts.app')
@section('content')
<h2 class="mb-2">Online text assignments &amp; projects</h2>
<p class="text-muted">Publish a prompt to an active course. Students hand in plain text once before the due date; grades and feedback are released after review. Offline assignments remain in the teacher dashboard.</p>
<div class="card mb-4"><div class="card-body">
<h3 class="h5">Publish assignment or project</h3>
<form action="{{ route('teacher.online-assignments.publish') }}" method="POST">@csrf
<div class="row g-3">
<div class="col-md-6"><label for="online-course">Course</label><select id="online-course" name="course_id" class="form-select" required>@foreach($courses as $course)<option value="{{ $course->id }}">{{ $course->course_name }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="online-title">Title</label><input id="online-title" name="title" maxlength="200" required class="form-control"></div>
<div class="col-12"><label for="online-type">Assessment type</label><select id="online-type" name="assessment_type" class="form-select"><option value="assignment">Text assignment</option><option value="project">Course project</option></select></div>
<div class="col-12"><label for="online-prompt">Prompt, deliverables or rubric</label><textarea id="online-prompt" name="description" required maxlength="5000" rows="4" class="form-control"></textarea></div>
<div class="col-md-6"><label for="online-due">Due date (end of day)</label><input id="online-due" name="due_date" type="date" min="{{ today()->toDateString() }}" required class="form-control"></div>
<div class="col-md-6"><label for="online-max">Maximum marks</label><input id="online-max" name="max_marks" type="number" step=".01" min=".01" max="999999.99" required class="form-control" value="100"></div>
</div><button class="btn btn-primary mt-3" @disabled($courses->isEmpty())>Publish text assignment</button>
</form>
</div></div>
<div class="card"><div class="card-body"><h3 class="h5">Published assignments</h3>
@forelse($assignments as $assignment)
<div class="border-bottom py-3"><strong>{{ $assignment->title }}</strong> <span class="badge text-bg-light">{{ ucfirst($assignment->assessment_type) }}</span><p class="text-muted mb-2">{{ $assignment->course->course_name }} · Due {{ $assignment->due_date?->format('Y-m-d') }} · {{ $assignment->max_marks }} marks · {{ $assignment->text_submissions_count }} awaiting review</p>
<a href="{{ route('teacher.online-assignments.show',$assignment->id) }}" class="btn btn-sm btn-outline-primary">Review submissions</a></div>
@empty <p class="text-muted">No online assignments published.</p> @endforelse
{{ $assignments->links() }}</div></div>
@endsection
