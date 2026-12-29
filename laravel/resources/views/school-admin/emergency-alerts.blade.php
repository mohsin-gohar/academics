@extends('layouts.app')
@section('content')
<h2 class="mb-2">Campus Notices</h2>
<p class="text-muted">Time-bound emergency and closure notices for this campus only. Visible inside the signed-in ERP to the selected audience; no email, SMS or push delivery.</p>
@if($manage)
<div class="card mb-4"><div class="card-body"><h3 class="h5">Publish a campus notice</h3>
<form method="POST" action="{{ route('campus-alerts.store') }}">@csrf
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="notice-title">Title</label><input class="form-control" id="notice-title" name="title" maxlength="255" value="{{ old('title') }}" required></div>
        <div class="col-md-3"><label class="form-label" for="notice-type">Notice type</label><select id="notice-type" class="form-select" name="alert_type" required>@foreach(\App\Models\EmergencyAlert::TYPES as $type)<option @selected(old('alert_type') === $type)>{{ $type }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="notice-audience">Audience</label><select id="notice-audience" class="form-select" name="audience" required><option value="">Choose audience</option><option value="all" @selected(old('audience') === 'all')>All campus roles</option><option value="student" @selected(old('audience') === 'student')>Students</option><option value="parent" @selected(old('audience') === 'parent')>Parents</option><option value="staff" @selected(old('audience') === 'staff')>Staff</option></select></div>
        <div class="col-md-6"><label class="form-label" for="notice-start">Effective date</label><input class="form-control" id="notice-start" type="date" name="effective_date" value="{{ old('effective_date', today()->toDateString()) }}" required></div>
        <div class="col-md-6"><label class="form-label" for="notice-end">Last visible date</label><input class="form-control" id="notice-end" type="date" name="end_date" value="{{ old('end_date', today()->toDateString()) }}" required></div>
        <div class="col-12"><small class="text-muted">Dates use application timezone ({{ config('app.timezone') }}).</small></div>
        <div class="col-12"><label class="form-label" for="notice-message">Notice text</label><textarea class="form-control" id="notice-message" name="message" required maxlength="3000">{{ old('message') }}</textarea></div>
        <div class="col-12"><input type="checkbox" id="confirm-notice" name="confirm_publish" value="1" required> <label for="confirm-notice">I confirm that this campus notice and its audience are correct.</label></div>
    </div>
    <button class="btn btn-primary mt-3">Publish notice</button>
</form></div></div>
@endif
<div class="card"><div class="card-body">
<h3 class="h5">{{ $manage ? 'Notice history' : 'Active notices for you' }}</h3>
@forelse($notices as $notice)
<article class="border-bottom py-3">
    <div class="small text-muted">{{ $notice->alert_type }} · {{ $notice->effective_date->format('Y-m-d') }} to {{ $notice->end_date?->format('Y-m-d') ?? 'Not recorded' }}</div>
    <h4 class="h6 mt-1">{{ $notice->title }}</h4>
    <p class="text-break mb-2">{{ $notice->message }}</p>
    @if($manage)
        @php
            $state = !$notice->is_active || $notice->revoked_at ? 'Revoked' : (!$notice->audience || !$notice->end_date ? 'Needs review' : ($notice->effective_date->isFuture() && !$notice->effective_date->isToday() ? 'Scheduled' : ($notice->end_date->lt(today()) ? 'Expired' : 'Active')));
        @endphp
        <div class="small mb-2">Audience: {{ ucfirst($notice->audience ?? 'Unassigned') }} · Status: {{ $state }}</div>
        @if($notice->is_active && !$notice->revoked_at)
        <form method="POST" action="{{ route('campus-alerts.revoke', $notice->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Revoke notice</button></form>
        @endif
    @endif
</article>
@empty<p class="text-muted">No notices.</p>@endforelse
{{ $notices->links() }}
</div></div>
@endsection
