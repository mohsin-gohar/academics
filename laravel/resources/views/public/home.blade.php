@extends('public.layout')

@section('title', 'Run Every Institution With Clarity — Academics ERP')

@push('styles')
<style>
    .hero { background: #fff; border-bottom: 1px solid var(--border); padding: 72px 0 64px; position: relative; overflow: hidden; }
    .hero::before { content: ''; position: absolute; inset: 0; background: radial-gradient(600px 300px at 90% 0%, rgba(22,143,138,.07), transparent 70%); pointer-events: none; }
    .hero h1 { font-size: clamp(2.1rem, 4.6vw, 3.3rem); line-height: 1.08; font-weight: 800; margin: 18px 0 16px; }
    .hero-lead { font-size: 1.06rem; color: var(--text-secondary); max-width: 540px; margin-bottom: 28px; }
    .hero-metrics { display: flex; flex-wrap: wrap; gap: 8px 24px; font-size: .88rem; color: var(--text-secondary); }
    .hero-metrics strong { color: var(--primary); }
    .snapshot { background: var(--bg-light); border: 1px solid var(--border); border-radius: 18px; padding: 22px; box-shadow: var(--shadow-lg); position: relative; }
    .kpi { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 14px; height: 100%; }
    .kpi-label { font-size: .68rem; color: var(--text-secondary); font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
    .kpi-value { font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 800; font-size: 1.6rem; line-height: 1.2; }
    .feature-icon { width: 44px; height: 44px; border-radius: 12px; background: #EEF4FF; color: var(--primary-blue); display: grid; place-items: center; margin-bottom: 16px; }
    .cta-band { background: var(--primary); border-radius: 20px; padding: 44px; color: #fff; box-shadow: var(--shadow-lg); }
    .cta-band h2 { color: #fff; }
    @media (max-width: 575.98px) { .hero { padding: 48px 0 44px; } .cta-band { padding: 28px; } }
</style>
@endpush

@section('content')
<section class="hero">
    <div class="ac-container position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="ac-eyebrow"><i class="fas fa-shield-halved"></i> Schools · Colleges · Universities · Centers</span>
                <h1>Run Every Institution With Clarity.</h1>
                <p class="hero-lead">Built for schools, colleges, universities, and coaching/training centers — unifying admissions, terms &amp; semesters, daily &amp; lecture attendance, GPA/CGPA transcripts, ID cards, verifiable certificates, fees &amp; scholarships, HR payroll, library, and transport.</p>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="{{ route('register') }}" class="ac-btn-primary ac-btn-lg">Start Your Free Month <i class="fas fa-arrow-right"></i></a>
                    <a href="{{ route('schools.directory') }}" class="ac-btn-outline ac-btn-lg"><i class="fas fa-building-columns"></i> Browse Institutions ({{ $schools->count() }})</a>
                    <a href="{{ route('public.certificate.verify') }}" class="ac-btn-outline ac-btn-lg"><i class="fas fa-certificate"></i> Verify Certificate</a>
                </div>
                <div class="hero-metrics">
                    <span><strong>{{ number_format($schools->count()) }}</strong> Active Campuses</span>
                    <span><strong>{{ number_format($totalStudents) }}</strong> Enrolled Scholars</span>
                    <span><strong>{{ number_format($totalTeachers) }}</strong> Faculty Educators</span>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="snapshot">
                    <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                        <div>
                            <div class="fw-bold small" style="color:var(--primary);">Live Institutional Snapshot</div>
                            <div style="font-size:.75rem; color:var(--text-secondary);">Real-time multi-tenant metrics</div>
                        </div>
                        <span class="px-2 py-1 rounded-pill text-white fw-semibold" style="background:var(--accent-teal); font-size:.7rem;"><i class="fas fa-circle me-1" style="font-size:.45rem; vertical-align:middle;"></i>Live</span>
                    </div>
                    <div class="row g-2 g-sm-3 mb-3">
                        <div class="col-4"><div class="kpi"><div class="kpi-label">Schools</div><div class="kpi-value" style="color:var(--primary);">{{ $schools->count() }}</div></div></div>
                        <div class="col-4"><div class="kpi"><div class="kpi-label">Students</div><div class="kpi-value" style="color:var(--primary-blue);">{{ $totalStudents }}</div></div></div>
                        <div class="col-4"><div class="kpi"><div class="kpi-label">Courses</div><div class="kpi-value" style="color:var(--accent-teal);">{{ $totalCourses }}</div></div></div>
                    </div>
                    <div class="bg-white rounded-3 border p-3">
                        <div class="small fw-bold mb-1" style="color:var(--primary);">Member Campuses</div>
                        @forelse($schools->take(3) as $s)
                            <div class="d-flex justify-content-between align-items-center gap-3 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                <div class="text-truncate">
                                    <div class="fw-semibold small text-truncate">{{ $s->school_name }}</div>
                                    <div style="font-size:.74rem; color:var(--text-secondary);">{{ $s->school_code }} · {{ $s->active_students_count }} students</div>
                                </div>
                                <a href="{{ route('school.portal', $s->school_code) }}" class="small fw-semibold text-nowrap" style="color:var(--primary-blue);" aria-label="Open {{ $s->school_name }} portal">Portal &rarr;</a>
                            </div>
                        @empty
                            <div class="small text-muted py-2">Register your first campus to see live metrics.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="schools" class="ac-section pb-3">
    <div class="ac-container">
        <div class="ac-section-head">
            <div>
                <h2>Active Schools on Academics</h2>
                <p>Explore dedicated campus portals, academic calendars, and student workspaces.</p>
            </div>
            <a href="{{ route('schools.directory') }}" class="ac-btn-outline">View Full Directory <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="row g-4">
            @forelse($schools->take(4) as $s)
                @php
                    $pColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)$s->primary_color) ? $s->primary_color : '#14243B';
                    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $s->school_name), 0, 2) ?: 'SC');
                @endphp
                <div class="col-12 col-md-6 d-flex">
                    <article class="ac-card ac-card-hover ac-card-flex w-100">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="ac-avatar" style="background:{{ $pColor }};" aria-hidden="true">{{ $initials }}</div>
                            <div class="min-w-0">
                                <h3 class="h6 fw-bold mb-1">{{ $s->school_name }}</h3>
                                <span class="ac-code">{{ \App\Services\InstitutionProfile::typeLabel($s) }} · {{ $s->school_code }} · {{ ucfirst($s->plan ?? 'basic') }}</span>
                            </div>
                        </div>
                        <p class="small mb-3 ac-clamp-2" style="color:var(--text-secondary);">{{ $s->motto ?: ($s->school_address ?: 'Official member institution on the Academics platform.') }}</p>
                        <div class="ac-card-footer">
                            <div class="ac-stats">
                                <span><i class="fas fa-user-graduate me-1" style="color:var(--primary-blue);"></i>{{ $s->active_students_count }} Students</span>
                                <span><i class="fas fa-chalkboard-teacher me-1" style="color:var(--accent-teal);"></i>{{ $s->active_teachers_count }} Teachers</span>
                                @if($s->school_address)
                                    <span class="text-truncate" style="max-width:100%;"><i class="fas fa-location-dot me-1"></i>{{ \Illuminate\Support\Str::afterLast($s->school_address, ', ') }}</span>
                                @endif
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('school.portal', $s->school_code) }}" class="ac-btn-primary flex-grow-1">Visit School Portal</a>
                                <a href="{{ route('public.events', ['code' => $s->school_code]) }}" class="ac-btn-outline ac-btn-icon" title="View events calendar" aria-label="View {{ $s->school_name }} events calendar"><i class="far fa-calendar-days"></i></a>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="ac-card text-center py-5">
                        <h4 class="h6 fw-bold">No schools published yet</h4>
                        <p class="small text-muted mb-3">Register a school to start onboarding.</p>
                        <a href="{{ route('register') }}" class="ac-btn-primary">Register Your School</a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section id="institutions" class="ac-section pb-3">
    <div class="ac-container">
        <div class="ac-section-head">
            <div>
                <h2>Adapted to Your Institution Type</h2>
                <p>Switch terminology, grading scales, attendance tracking, and currency automatically for your campus.</p>
            </div>
        </div>
        <div class="row g-4">
            @foreach([
                ['school', 'fa-school', 'Schools (K-12)', 'Classes, sections, daily attendance, term report cards, parent portal, transport, and library.'],
                ['college', 'fa-building-columns', 'Colleges', 'Programs, semesters, dual daily & lecture attendance, 4.0 GPA transcripts, scholarships, and ID cards.'],
                ['university', 'fa-university', 'Universities', 'Departments, degree programs, credit-weighted SGPA/CGPA, faculty courses, and verifiable credentials.'],
                ['center', 'fa-chalkboard-user', 'Coaching & Training Centers', 'Batches, intakes, competency grading (Distinction/Merit/Pass), installments, and completion certificates.'],
            ] as [$typeKey, $icon, $title, $desc])
                <div class="col-12 col-md-6 col-lg-3 d-flex">
                    <div class="ac-card ac-card-hover w-100">
                        <div class="feature-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></div>
                        <h3 class="h6 fw-bold mb-2">{{ $title }}</h3>
                        <p class="small mb-3" style="color:var(--text-secondary);">{{ $desc }}</p>
                        <a href="{{ route('schools.directory', ['type' => $typeKey]) }}" class="small fw-semibold" style="color:var(--primary-blue);">Explore {{ $title }} &rarr;</a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="features" class="ac-section pb-3">
    <div class="ac-container">
        <div class="ac-section-head">
            <div>
                <h2>Built for Every Department on Campus</h2>
                <p>Ten role-specific workspaces engineered with strict tenant isolation.</p>
            </div>
        </div>
        <div class="row g-4">
            @php
                $features = [
                    ['fa-graduation-cap', 'Academic Operations', 'Courses, timetables, homework assignments, and weighted term assessments across all classes.'],
                    ['fa-users-cog', '10-Role Access Control', 'Dedicated consoles for administrators, principals, accountants, HR, librarians, transport, teachers, students, and parents.'],
                    ['fa-file-invoice-dollar', 'Offline Fee & Expense Ledger', 'Issue invoices, record Cash, Bank Transfer, or Cheque receipts, and approve campus expenses.'],
                    ['fa-id-badge', 'HR, Leave & Payroll', 'Faculty profiles, departments, leave workflows, salary structures, and monthly payslips.'],
                    ['fa-book', 'Library & Transport Fleet', 'ISBN catalogues, book circulation, bus routes, stops, drivers, and student allocations.'],
                    ['fa-bell', 'Parent Portal & Alerts', 'Parents monitor attendance, marks, fee balances, announcements, and teacher messages.'],
                ];
            @endphp
            @foreach($features as [$icon, $fTitle, $fDesc])
                <div class="col-12 col-md-6 col-lg-4 d-flex">
                    <div class="ac-card ac-card-hover w-100">
                        <div class="feature-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></div>
                        <h3 class="h6 fw-bold mb-2">{{ $fTitle }}</h3>
                        <p class="small mb-0" style="color:var(--text-secondary);">{{ $fDesc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="get-started" class="ac-section pb-0">
    <div class="ac-container">
        <div class="cta-band d-flex flex-wrap justify-content-between align-items-center gap-4">
            <div style="max-width:600px;">
                <h2 class="fw-bold mb-2" style="font-size:clamp(1.35rem, 2.6vw, 1.7rem);">Ready to Modernize Your Campus Operations?</h2>
                <p class="mb-0 small" style="color:#CBD5E1;">Launch a dedicated workspace today — your first 30 days include full multi-module access.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('register') }}" class="btn btn-light fw-semibold px-4 py-2" style="border-radius:10px;">Start Free Trial</a>
                <a href="{{ route('public.contact') }}" class="btn btn-outline-light fw-semibold px-4 py-2" style="border-radius:10px;">Talk to Our Team</a>
            </div>
        </div>
    </div>
</section>
@endsection
