@extends('public.layout')

@section('title', 'Contact Us — Academics ERP')

@section('content')
<section style="background:#fff; border-bottom:1px solid var(--border); padding:52px 0 40px;">
    <div class="ac-container">
        <span class="ac-eyebrow"><i class="fas fa-headset"></i> We reply within one business day</span>
        <h1 class="fw-bold mt-3 mb-2" style="font-size:clamp(1.85rem, 3.6vw, 2.5rem);">Contact Academics</h1>
        <p class="mb-0" style="color:var(--text-secondary); max-width:600px;">Questions about multi-campus onboarding, custom role workflows, or admissions at a member school? Reach out directly.</p>
    </div>
</section>

<section class="ac-section pt-5 pb-2">
    <div class="ac-container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-5">
                <div class="ac-card" style="height:auto;">
                    <h2 class="h5 fw-bold mb-2">Platform & Admissions Support</h2>
                    <p class="small mb-4" style="color:var(--text-secondary);">Our onboarding engineers help principals, administrators, and IT coordinators set up campuses smoothly.</p>
                    <ul class="list-unstyled d-grid gap-3 small mb-0">
                        <li class="d-flex gap-3">
                            <span class="d-grid place-items-center rounded-3 flex-shrink-0" style="width:38px;height:38px;background:#EEF4FF;color:var(--primary-blue);display:grid;place-items:center;"><i class="fas fa-envelope"></i></span>
                            <div><div class="fw-bold" style="color:var(--primary);">Email Support</div><a href="mailto:support@academics.app" class="fw-semibold" style="color:var(--primary-blue);">support@academics.app</a></div>
                        </li>
                        <li class="d-flex gap-3">
                            <span class="rounded-3 flex-shrink-0" style="width:38px;height:38px;background:#E7F6F5;color:var(--accent-teal);display:grid;place-items:center;"><i class="fas fa-clock"></i></span>
                            <div><div class="fw-bold" style="color:var(--primary);">Operating Hours</div><span style="color:var(--text-secondary);">Mon – Sat, 8:30 AM – 6:30 PM PKT</span></div>
                        </li>
                        <li class="d-flex gap-3">
                            <span class="rounded-3 flex-shrink-0" style="width:38px;height:38px;background:#FEF3C7;color:#B45309;display:grid;place-items:center;"><i class="fas fa-building-columns"></i></span>
                            <div><div class="fw-bold" style="color:var(--primary);">Member Schools</div><a href="{{ route('schools.directory') }}" style="color:var(--primary-blue);">Browse the schools directory &rarr;</a></div>
                        </li>
                    </ul>
                    <div class="mt-4 pt-4 border-top">
                        <div class="fw-bold small mb-2" style="color:var(--primary);">Launching a new school?</div>
                        <a href="{{ route('register') }}" class="ac-btn-primary w-100">Start Your 30-Day Free Trial</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="ac-card" style="height:auto;">
                    <h2 class="h5 fw-bold mb-3">Send a Message</h2>
                    @if(session('success'))<div class="alert alert-success small d-flex gap-2 align-items-center" role="status"><i class="fas fa-circle-check"></i>{{ session('success') }}</div>@endif
                    @if($errors->any())<div class="alert alert-danger small" role="alert">{{ $errors->first() }}</div>@endif

                    <form method="POST" action="{{ route('public.contact.store') }}" class="row g-3">
                        @csrf
                        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
                        <div class="col-md-6">
                            <label for="c_name" class="form-label">Your Name *</label>
                            <input id="c_name" type="text" name="name" value="{{ old('name') }}" required class="form-control" placeholder="e.g. Ayesha Khan" autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label for="c_email" class="form-label">Email Address *</label>
                            <input id="c_email" type="email" name="email" value="{{ old('email') }}" required class="form-control" placeholder="you@school.edu.pk" autocomplete="email">
                        </div>
                        <div class="col-md-6">
                            <label for="c_school" class="form-label">School (Optional)</label>
                            <select id="c_school" name="school_id" class="form-select">
                                <option value="">Platform / General Inquiry</option>
                                @foreach($schools as $sch)<option value="{{ $sch->id }}" {{ old('school_id') == $sch->id ? 'selected' : '' }}>{{ $sch->school_name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="c_subject" class="form-label">Subject *</label>
                            <input id="c_subject" type="text" name="subject" value="{{ old('subject') }}" required class="form-control" placeholder="e.g. Campus onboarding demo">
                        </div>
                        <div class="col-12">
                            <label for="c_message" class="form-label">Message *</label>
                            <textarea id="c_message" name="message" rows="5" required minlength="10" class="form-control" placeholder="Tell us about your campus, number of students, and what you need help with…">{{ old('message') }}</textarea>
                        </div>
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="small" style="color:var(--text-secondary);"><i class="fas fa-lock me-1"></i>Your details are never shared.</span>
                            <button type="submit" class="ac-btn-primary"><i class="fas fa-paper-plane"></i> Submit Inquiry</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
