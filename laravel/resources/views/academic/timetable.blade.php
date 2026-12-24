@extends('layouts.app')
@section('content')
<h2 class="mb-2">Weekly Timetable</h2>
<p class="text-muted">Recurring course times in the school's local schedule. Course date ranges apply.</p>
@if(auth()->user()->isParent())
<form method="GET" class="mb-3">
    <label for="timetable-child" class="form-label">Child</label>
    <select id="timetable-child" name="student" class="form-select">@foreach($children as $child)<option value="{{ $child->id }}" @selected($selected?->id === $child->id)>{{ $child->full_name }}</option>@endforeach</select>
    <button class="btn btn-secondary mt-2">View timetable</button>
</form>
@endif
@if($manage)
<div class="card mb-4"><div class="card-body"><h3 class="h5">Schedule a weekly course</h3>
<form method="POST" action="{{ route('timetable.store') }}">@csrf
<div class="row g-3">
    <div class="col-lg-5"><label for="slot-course" class="form-label">Course / assigned teacher</label><select id="slot-course" name="course_id" class="form-select" required><option value="">Choose course</option>@foreach($courses as $course)<option value="{{ $course->id }}">{{ $course->course_name }} / {{ $course->instructor->full_name }}</option>@endforeach</select></div>
    <div class="col-lg-3"><label for="slot-day" class="form-label">Weekday</label><select id="slot-day" name="day_of_week" class="form-select">@foreach(\App\Models\Timetable::DAYS as $day)<option>{{ $day }}</option>@endforeach</select></div>
    <div class="col-md-2"><label for="slot-start" class="form-label">Start</label><input id="slot-start" type="time" name="start_time" class="form-control" required></div>
    <div class="col-md-2"><label for="slot-end" class="form-label">End</label><input id="slot-end" type="time" name="end_time" class="form-control" required></div>
    <div class="col-md-5"><label for="slot-room" class="form-label">Room (optional)</label><input id="slot-room" name="room" class="form-control" maxlength="100"></div>
</div>
<button class="btn btn-primary mt-3" @disabled($courses->isEmpty())>Add slot</button>
</form></div></div>
@endif
@foreach(\App\Models\Timetable::DAYS as $day)
<div class="card mb-3"><div class="card-body"><h3 class="h5">{{ $day }}</h3>
<div class="table-responsive"><table class="table"><thead><tr><th>Time</th><th>Course</th><th>Teacher</th><th>Room</th><th>Course dates</th>@if($manage)<th>Status</th><th>Action</th>@endif</tr></thead><tbody>
@forelse($slots->get($day, collect()) as $slot)
<tr><td>{{ $slot->startLabel() }}–{{ $slot->endLabel() }}</td><td>{{ $slot->course->course_name }}</td><td>{{ $slot->teacher->full_name }}</td><td>{{ $slot->room ?: '—' }}</td><td>{{ $slot->effective_from?->format('Y-m-d') ?? 'Not recorded' }} – {{ $slot->effective_until?->format('Y-m-d') ?? 'Not recorded' }}</td>
@if($manage)<td>{{ $slot->status }}</td><td>@if($slot->status === 'Active')<form method="POST" action="{{ route('timetable.cancel', $slot->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Cancel slot</button></form>@else — @endif</td>@endif</tr>
@empty<tr><td colspan="{{ $manage ? 7 : 5 }}">No slots.</td></tr>@endforelse
</tbody></table></div>
</div></div>
@endforeach
@endsection
