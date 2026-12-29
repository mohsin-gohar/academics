@extends('layouts.app')
@section('content')
<h2 class="mb-2">Admissions desk</h2>
<p class="text-muted">Record and review campus applications, then create a student account after acceptance. This internal desk does not send email or collect uploaded documents.</p>
<div class="row g-2 mb-4">
    @foreach(\App\Models\AdmissionApplication::STATUSES as $state)
    <div class="col-6 col-md-4 col-xl-2">
        <a class="card h-100 text-decoration-none {{ $status === $state ? 'border-primary' : '' }}" href="{{ route('admissions.index', ['status' => $state]) }}">
            <div class="card-body"><span class="text-muted">{{ ucfirst(str_replace('_', ' ', $state)) }}</span><div class="h4 mb-0">{{ $counts[$state] ?? 0 }}</div></div>
        </a>
    </div>
    @endforeach
</div>
<details class="card mb-4" open>
    <summary class="card-header fw-semibold">New application</summary>
    <div class="card-body">
        <form method="POST" action="{{ route('admissions.store') }}">@csrf
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="applicant-name">Student name</label><input class="form-control" id="applicant-name" name="applicant_name" maxlength="100" required></div>
                <div class="col-md-6"><label class="form-label" for="applicant-email">Student email</label><input class="form-control" id="applicant-email" name="applicant_email" type="email" maxlength="150" required></div>
                <div class="col-md-4"><label class="form-label" for="guardian-name">Guardian name (optional)</label><input class="form-control" id="guardian-name" name="guardian_name" maxlength="100"></div>
                <div class="col-md-4"><label class="form-label" for="guardian-phone">Guardian contact (optional)</label><input class="form-control" id="guardian-phone" name="guardian_phone" type="tel" maxlength="20"></div>
                <div class="col-md-4"><label class="form-label" for="class-interest">Requested grade/class (optional)</label><input class="form-control" id="class-interest" name="class_interest" maxlength="100"></div>
            </div>
            <button class="btn btn-primary mt-3">Record application</button>
        </form>
    </div>
</details>
<div class="card"><div class="card-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><h3 class="h5 mb-0">Applications{{ $status ? ' · '.ucfirst(str_replace('_', ' ', $status)) : '' }}</h3><a href="{{ route('admissions.index') }}" class="btn btn-sm btn-outline-secondary">All applications</a></div>
    @forelse($applications as $item)
    <details class="border rounded mb-3 p-3">
        <summary><strong>{{ $item->applicant_name }}</strong> · #{{ $item->id }} · <span class="badge bg-secondary">{{ ucfirst(str_replace('_',' ', $item->status)) }}</span></summary>
        <p class="mt-2 mb-1">{{ $item->applicant_email }} · Requested class: {{ $item->class_interest ?: 'Not specified' }}</p>
        @if($item->guardian_name || $item->guardian_phone)<p class="text-muted small">{{ $item->guardian_name }} {{ $item->guardian_phone }}</p>@endif
        @if($item->editable())
        <form method="POST" action="{{ route('admissions.update', $item->id) }}" class="row g-2 mt-2">@csrf @method('PUT')
            <div class="col-md-6"><label class="form-label" for="name-{{ $item->id }}">Student name</label><input id="name-{{ $item->id }}" class="form-control" name="applicant_name" required maxlength="100" value="{{ $item->applicant_name }}"></div>
            <div class="col-md-6"><label class="form-label" for="email-{{ $item->id }}">Student email</label><input id="email-{{ $item->id }}" class="form-control" type="email" name="applicant_email" required maxlength="150" value="{{ $item->applicant_email }}"></div>
            <div class="col-md-4"><label class="form-label" for="guardian-{{ $item->id }}">Guardian name</label><input id="guardian-{{ $item->id }}" class="form-control" name="guardian_name" maxlength="100" value="{{ $item->guardian_name }}"></div>
            <div class="col-md-4"><label class="form-label" for="phone-{{ $item->id }}">Guardian contact</label><input id="phone-{{ $item->id }}" class="form-control" name="guardian_phone" maxlength="20" value="{{ $item->guardian_phone }}"></div>
            <div class="col-md-4"><label class="form-label" for="class-{{ $item->id }}">Requested class</label><input id="class-{{ $item->id }}" class="form-control" name="class_interest" maxlength="100" value="{{ $item->class_interest }}"></div>
            <div class="col-12"><button class="btn btn-sm btn-outline-primary">Save details</button></div>
        </form>
        @endif
        <div class="d-flex flex-wrap gap-2 mt-3">
            @foreach(\App\Models\AdmissionApplication::TRANSITIONS[$item->status] ?? [] as $next)
            <form method="POST" action="{{ route('admissions.transition', $item->id) }}">@csrf<input type="hidden" name="status" value="{{ $next }}"><button class="btn btn-sm btn-outline-secondary">{{ ucfirst(str_replace('_',' ',$next)) }}</button></form>
            @endforeach
        </div>
        @if($item->status === 'accepted')
        <form method="POST" action="{{ route('admissions.enroll', $item->id) }}" class="mt-3">@csrf
            <label class="form-label" for="enrolled-{{ $item->id }}">Enrollment date</label><input id="enrolled-{{ $item->id }}" type="date" class="form-control mb-2" name="enrolled_on" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required>
            <button class="btn btn-success btn-sm">Enroll student</button>
            <p class="small text-muted mt-2">Creates the student account; class, section, courses and fees are assigned in their respective desks.</p>
        </form>
        @elseif($item->status === 'enrolled')
        <p class="mt-2 mb-0">Enrollment date: {{ $item->enrolled_on?->format('Y-m-d') ?? 'Unavailable' }}. 
            @if($item->student)<a href="{{ route('student.students.edit', $item->student->id) }}">Student {{ $item->student->student_number }}</a>@else Linked record unavailable; contact school administration.@endif
        </p>
        @endif
    </details>
    @empty <p class="text-muted">No applications in this view.</p> @endforelse
    {{ $applications->links() }}
</div></div>
@endsection
