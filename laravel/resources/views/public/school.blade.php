@extends('public.layout')

@section('title', $school->school_name . ' — Official Campus Portal')

@section('content')
@php
    $pColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)$school->primary_color) ? $school->primary_color : '#14243B';
    $sColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$school->secondary_color) ? $school->secondary_color : '#168F8A';
    // Adapt text against the chosen surface instead of assuming white is readable.
    $contrast = static function(string $color): string {
        $hex = strlen($color) === 4 ? preg_replace('/([0-9a-fA-F])/', '$1$1', substr($color,1)) : substr($color,1,6);
        $rgb = array_map(fn($part)=>hexdec($part)/255,str_split($hex,2));
        if(count($rgb)!==3) return '#FFFFFF';
        $linear = array_map(fn($v)=>$v<=0.04045 ? $v/12.92 : (($v+0.055)/1.055)**2.4,$rgb);
        return 0.2126*$linear[0]+0.7152*$linear[1]+0.0722*$linear[2] > 0.179 ? '#000000' : '#FFFFFF';
    };
    $desc = optional($settings)->public_page_description ?: ($school->motto ?: 'No school description provided yet.');
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $school->school_name), 0, 2) ?: 'SC');
@endphp

<section style="background:#fff; border-bottom:1px solid var(--border); padding:56px 0 52px;">
    <div class="ac-container">
        <nav aria-label="Breadcrumb" class="small mb-3" style="color:var(--text-secondary);">
            <a href="{{ route('schools.directory') }}" style="color:var(--text-secondary);">Schools</a>
            <i class="fas fa-chevron-right mx-2" style="font-size:.6rem;"></i>
            <span style="color:var(--primary); font-weight:600;">{{ $school->school_code }}</span>
        </nav>
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="ac-avatar" style="background:{{ $pColor }}; color:{{ $contrast($pColor) }}; width:56px; height:56px;" aria-hidden="true">{{ $initials }}</div>
                    <span class="ac-eyebrow" style="background:#F1F5F9; color:{{ $pColor }};"><i class="fas fa-certificate"></i> {{ ucfirst($school->plan ?? 'basic') }} Member</span>
                </div>
                <h1 class="fw-bold mb-3" style="font-size:clamp(1.9rem, 4vw, 2.8rem); line-height:1.12;">{{ optional($settings)->public_page_title ?: $school->school_name }}</h1>
                <p class="mb-4" style="color:var(--text-secondary); font-size:1.02rem; max-width:580px;">{{ $desc }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('login') }}" class="ac-btn-primary" style="background:{{ $pColor }}; color:{{ $contrast($pColor) }}; border-color:{{ $pColor }};"><i class="fas fa-right-to-bracket"></i> Portal Login</a>
                    <a href="{{ route('public.events', ['code' => $school->school_code]) }}" class="ac-btn-outline"><i class="far fa-calendar-days"></i> Events Calendar</a>
                    <a href="{{ route('schools.directory') }}" class="ac-btn-outline"><i class="fas fa-arrow-left"></i> All Schools</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ac-card" style="background:var(--bg-light); box-shadow:var(--shadow-md);">
                    <div class="row g-2 text-center mb-3">
                        @foreach([['Students', $studentCount], ['Teachers', $teacherCount], ['Courses', $courseCount]] as [$lbl, $val])
                            <div class="col-4">
                                <div class="bg-white p-3 rounded-3 border h-100">
                                    <div class="fs-4 fw-bold brand-font" style="color:{{ $pColor }};">{{ number_format($val) }}</div>
                                    <div class="text-uppercase fw-bold" style="font-size:.66rem; color:var(--text-secondary); letter-spacing:.05em;">{{ $lbl }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <ul class="list-unstyled small d-grid gap-2 mb-0" style="color:var(--text-secondary);">
                        @if($school->school_address)<li class="d-flex gap-2"><i class="fas fa-location-dot mt-1" style="color:{{ $pColor }}; width:14px;"></i><span>{{ $school->school_address }}</span></li>@endif
                        @if($school->school_phone)<li class="d-flex gap-2"><i class="fas fa-phone mt-1" style="color:{{ $pColor }}; width:14px;"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->school_phone) }}" style="color:inherit;">{{ $school->school_phone }}</a></li>@endif
                        @if($school->school_email)<li class="d-flex gap-2"><i class="fas fa-envelope mt-1" style="color:{{ $pColor }}; width:14px;"></i><a href="mailto:{{ $school->school_email }}" style="color:inherit; word-break:break-all;">{{ $school->school_email }}</a></li>@endif
                        @if($school->website && preg_match('/^https?:\/\//i',$school->website))<li><a href="{{ $school->website }}" rel="noopener noreferrer">School website</a></li>@endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

@if($announcements->count())
<section id="announcements" class="ac-section pb-2">
    <div class="ac-container">
        <div class="ac-section-head"><div><h2>Latest Campus Announcements</h2><p>Official notices from the school administration.</p></div></div>
        <div class="row g-3">
            @foreach($announcements as $ann)
                <div class="col-12 col-md-4 d-flex">
                    <div class="ac-card ac-card-hover w-100">
                        <span class="badge rounded-pill mb-2" style="background:#EEF4FF; color:{{ $pColor }};">{{ ucfirst($ann->priority ?? 'Normal') }}</span>
                        <h3 class="h6 fw-bold mb-2">{{ $ann->title }}</h3>
                        <p class="small mb-0" style="color:var(--text-secondary);">{{ \Illuminate\Support\Str::limit($ann->content, 170) }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section id="events" class="ac-section pb-2">
    <div class="ac-container">
        <div class="ac-section-head">
            <div><h2>Upcoming Events & Academic Dates</h2><p>What's happening at {{ $school->school_name }}.</p></div>
            <a href="{{ route('public.events', ['code' => $school->school_code]) }}" class="ac-btn-outline ac-btn-sm">Full Calendar <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="row g-3">
            @forelse($events as $ev)
                <div class="col-12 col-md-6 col-lg-4 d-flex">
                    <div class="ac-card ac-card-hover d-flex gap-3 align-items-start w-100">
                        <div class="text-center rounded-3 py-2 flex-shrink-0" style="width:56px; background:#EEF4FF; color:{{ $pColor }};">
                            <div class="fw-bold fs-5 lh-1 brand-font" style="color:{{ $pColor }};">{{ \Carbon\Carbon::parse($ev->event_date)->format('d') }}</div>
                            <div class="text-uppercase fw-bold" style="font-size:.65rem;">{{ \Carbon\Carbon::parse($ev->event_date)->format('M') }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="fw-bold small" style="color:var(--primary);">{{ $ev->title }}</div>
                            <div style="font-size:.75rem; border-left:3px solid {{ $sColor }}; padding-left:5px; color:var(--text-secondary); font-weight:600;">{{ $ev->event_type }}</div>
                            @if($ev->description)<p class="small mb-0 mt-1" style="color:var(--text-secondary); font-size:.8rem;">{{ \Illuminate\Support\Str::limit($ev->description, 95) }}</p>@endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="ac-card text-center py-4 small text-muted">No upcoming events published yet.</div></div>
            @endforelse
        </div>
    </div>
</section>
@endsection
