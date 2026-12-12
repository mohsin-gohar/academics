@extends('public.layout')

@section('title', 'Academic Events & Calendar — Academics')

@push('styles')
<style>
    .filter-bar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; }
    .chip-group { display: flex; flex-wrap: wrap; gap: 6px; }
    .chip { display: inline-flex; align-items: center; padding: 7px 14px; border-radius: 999px; font-size: .82rem; font-weight: 600; border: 1px solid var(--border); background: #fff; color: var(--text-secondary); transition: all .15s; white-space: nowrap; }
    .chip:hover { border-color: var(--primary); color: var(--primary); }
    .chip.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .seg { display: inline-flex; padding: 3px; background: var(--bg-light); border: 1px solid var(--border); border-radius: 10px; }
    .seg a { padding: 6px 14px; font-size: .82rem; font-weight: 600; color: var(--text-secondary); border-radius: 8px; }
    .seg a.active { background: #fff; color: var(--primary); box-shadow: var(--shadow-sm); }
</style>
@endpush

@section('content')
<section style="background:#fff; border-bottom:1px solid var(--border); padding:52px 0 36px;">
    <div class="ac-container">
        <h1 class="fw-bold mb-2" style="font-size:clamp(1.8rem, 3.6vw, 2.4rem);">{{ $selectedSchool ? $selectedSchool->school_name . ' — Events' : 'Academic Calendar & Campus Events' }}</h1>
        <p class="mb-4 small" style="color:var(--text-secondary); max-width:640px;">Examinations, parent-teacher conferences, STEM exhibitions, and official holidays across member schools.</p>

        <form method="GET" action="{{ route('public.events') }}" class="mb-3" style="max-width:420px;">
            <input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="view" value="{{ $view }}">
            <label for="schoolFilter" class="visually-hidden">Filter by school</label>
            <select id="schoolFilter" name="code" class="form-select" onchange="this.form.submit()">
                <option value="">All Member Schools</option>
                @foreach($schools as $sch)
                    <option value="{{ $sch->school_code }}" {{ $code === $sch->school_code ? 'selected' : '' }}>{{ $sch->school_name }} ({{ $sch->school_code }})</option>
                @endforeach
            </select>
        </form>

        <div class="filter-bar">
            <div class="chip-group" role="group" aria-label="Event type">
                @foreach(['all' => 'All Types', 'Function' => 'Functions', 'Exam' => 'Exams', 'Meeting' => 'Meetings', 'Holiday' => 'Holidays'] as $tKey => $tLabel)
                    <a href="{{ route('public.events', array_filter(['code' => $code, 'type' => $tKey, 'view' => $view])) }}" class="chip {{ strtolower($type) === strtolower($tKey) ? 'active' : '' }}">{{ $tLabel }}</a>
                @endforeach
            </div>
            <div class="seg" role="group" aria-label="Time range">
                <a href="{{ route('public.events', array_filter(['code' => $code, 'type' => $type, 'view' => 'upcoming'])) }}" class="{{ $view === 'upcoming' ? 'active' : '' }}">Upcoming</a>
                <a href="{{ route('public.events', array_filter(['code' => $code, 'type' => $type, 'view' => 'past'])) }}" class="{{ $view === 'past' ? 'active' : '' }}">Past</a>
            </div>
        </div>
    </div>
</section>

<section class="ac-section pt-5 pb-2">
    <div class="ac-container">
        <div class="row g-3">
            @forelse($events as $ev)
                <div class="col-12 col-md-6 d-flex">
                    <div class="ac-card ac-card-hover d-flex gap-3 align-items-start w-100">
                        <div class="text-center rounded-3 py-2 flex-shrink-0" style="width:62px; background:#EEF4FF;">
                            <div class="fw-bold fs-4 lh-1 brand-font">{{ \Carbon\Carbon::parse($ev->event_date)->format('d') }}</div>
                            <div class="text-uppercase fw-bold" style="font-size:.64rem; color:var(--text-secondary);">{{ \Carbon\Carbon::parse($ev->event_date)->format('M Y') }}</div>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <h3 class="h6 fw-bold mb-0">{{ $ev->title }}</h3>
                                <span class="badge rounded-pill flex-shrink-0" style="background:{{ $ev->is_holiday ? '#FEF3C7' : '#E7EEF8' }}; color:{{ $ev->is_holiday ? '#B45309' : '#14243B' }};">{{ $ev->event_type }}</span>
                            </div>
                            @if($ev->school)
                                <a href="{{ route('school.portal', $ev->school->school_code) }}" class="small fw-semibold d-inline-block mb-1" style="color:var(--primary-blue);">{{ $ev->school->school_name }}</a>
                            @endif
                            @if($ev->description)<p class="small mb-0" style="color:var(--text-secondary);">{{ $ev->description }}</p>@endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="ac-card text-center py-5">
                        <i class="far fa-calendar-xmark fa-2x mb-2" style="color:var(--text-secondary);"></i>
                        <h4 class="h6 fw-bold">No events found for this filter</h4>
                        <p class="small text-muted mb-3">Try switching between Upcoming and Past, or select All Member Schools.</p>
                        <a href="{{ route('public.events') }}" class="ac-btn-outline ac-btn-sm"><i class="fas fa-rotate-left"></i> Reset Filters</a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
