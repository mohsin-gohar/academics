@extends('public.layout')

@section('title', 'Schools Directory — Academics')

@section('content')
<section style="background:#fff; border-bottom:1px solid var(--border); padding:56px 0 44px;">
    <div class="ac-container">
        <span class="ac-eyebrow" style="background:#E7F6F5; color:var(--accent-teal);">Academics Multi-School Network</span>
        <h1 class="fw-bold mt-3 mb-2" style="font-size:clamp(1.9rem, 3.8vw, 2.6rem);">Find Your School</h1>
        <p class="mb-4" style="color:var(--text-secondary); max-width:620px;">Every institution on Academics has its own isolated workspace, public campus portal, and academic events calendar.</p>
        <form method="GET" action="{{ route('schools.directory') }}" class="d-flex flex-wrap gap-2" style="max-width:760px;" role="search">
            <div class="position-relative flex-grow-1" style="min-width:220px;">
                <i class="fas fa-magnifying-glass position-absolute" style="left:14px; top:50%; transform:translateY(-50%); color:#98A2B3;" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="Search by institution name, code, or city" aria-label="Search institutions" class="form-control" style="padding-left:40px;">
            </div>
            <select name="type" class="form-select" style="width:auto;" aria-label="Institution type">
                <option value="">All Types</option>
                @foreach(\App\Services\InstitutionProfile::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(($type ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="ac-btn-primary"><i class="fas fa-search"></i> Search</button>
            @if($q !== '' || ! empty($type))
                <a href="{{ route('schools.directory') }}" class="ac-btn-outline" aria-label="Clear search filter"><i class="fas fa-xmark"></i> Clear</a>
            @endif
        </form>
        @if($q !== '')
            <p class="small mt-3 mb-0" style="color:var(--text-secondary);">
                Showing <strong style="color:var(--primary);">{{ $schools->count() }}</strong> {{ \Illuminate\Support\Str::plural('result', $schools->count()) }} for “<strong style="color:var(--primary);">{{ $q }}</strong>”
            </p>
        @endif
    </div>
</section>

<section class="ac-section pt-5 pb-2">
    <div class="ac-container">
        <div class="row g-4">
            @forelse($schools as $s)
                @php
                    $pColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)$s->primary_color) ? $s->primary_color : '#14243B';
                    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $s->school_name), 0, 2) ?: 'SC');
                @endphp
                <div class="col-12 col-md-6 col-lg-4 d-flex">
                    <article class="ac-card ac-card-hover ac-card-flex w-100">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="ac-avatar" style="background:{{ $pColor }};" aria-hidden="true">{{ $initials }}</div>
                            <div class="min-w-0">
                                <h3 class="h6 fw-bold mb-1">{{ $s->school_name }}</h3>
                                <span class="ac-code">{{ \App\Services\InstitutionProfile::typeLabel($s) }} · {{ $s->school_code }}</span>
                            </div>
                        </div>
                        <p class="small mb-2 ac-clamp-2" style="color:var(--text-secondary);">{{ $s->motto ?: 'Official member school on the Academics platform.' }}</p>
                        @if($s->school_address)
                            <div class="small mb-3" style="color:var(--text-secondary); font-size:.8rem;">
                                <i class="fas fa-location-dot me-1" style="color:var(--primary-blue);"></i>{{ $s->school_address }}
                            </div>
                        @endif
                        <div class="ac-card-footer">
                            <div class="ac-stats">
                                <span><i class="fas fa-user-graduate me-1" style="color:var(--primary-blue);"></i><strong>{{ $s->active_students_count }}</strong> students</span>
                                <span><i class="fas fa-chalkboard-teacher me-1" style="color:var(--accent-teal);"></i><strong>{{ $s->active_teachers_count }}</strong> teachers</span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('school.portal', $s->school_code) }}" class="ac-btn-primary flex-grow-1">Visit School</a>
                                <a href="{{ route('public.events', ['code' => $s->school_code]) }}" class="ac-btn-outline ac-btn-icon" title="View academic calendar" aria-label="View {{ $s->school_name }} academic calendar"><i class="far fa-calendar"></i></a>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="ac-card text-center py-5">
                        <i class="fas fa-school fa-2x mb-3" style="color:var(--text-secondary);"></i>
                        <h4 class="h5 fw-bold">No matching schools found</h4>
                        <p class="small text-muted mb-3">Try a different keyword or clear your search filter.</p>
                        <a href="{{ route('schools.directory') }}" class="ac-btn-outline"><i class="fas fa-rotate-left"></i> Reset Filter</a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
