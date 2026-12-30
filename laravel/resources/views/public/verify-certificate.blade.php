@extends('public.layout')

@section('title', 'Verify Certificate — Academics ERP')

@section('content')
<section class="ac-section">
    <div class="ac-container" style="max-width:680px;">
        <div class="ac-card p-4 p-sm-5">
            <span class="ac-eyebrow mb-3"><i class="fas fa-certificate"></i> Official Verification</span>
            <h1 class="h3 fw-bold mb-2">Verify a Certificate</h1>
            <p class="small mb-4" style="color:var(--text-secondary);">Enter the certificate verification code printed at the bottom of a credential issued by an institution that has enabled public verification.</p>

            <form method="GET" action="{{ route('public.certificate.verify') }}" class="d-flex flex-column flex-sm-row gap-2 mb-4">
                <input type="text" name="code" value="{{ $rawCode }}" maxlength="32" required placeholder="e.g. A1B2C3D4E5F6" class="form-control text-uppercase" aria-label="Verification code">
                <button type="submit" class="ac-btn-primary text-nowrap">Verify Code</button>
            </form>

            @if($searched)
                @if($result)
                    <div class="rounded-3 border p-4" style="background:{{ $result['status'] === 'Issued' ? '#ecfdf5' : '#fef2f2' }};border-color:{{ $result['status'] === 'Issued' ? '#a7f3d0' : '#fecaca' }};">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong class="{{ $result['status'] === 'Issued' ? 'text-success' : 'text-danger' }}">
                                {{ $result['status'] === 'Issued' ? 'Verified Active Certificate' : 'Certificate Revoked' }}
                            </strong>
                            <span class="small fw-semibold">{{ $result['certificate_number'] }}</span>
                        </div>
                        <dl class="row mb-0 small g-2">
                            <dt class="col-5 text-muted">Institution</dt><dd class="col-7 mb-1 fw-semibold">{{ $result['school_name'] }} ({{ $result['school_code'] }})</dd>
                            <dt class="col-5 text-muted">Holder Name</dt><dd class="col-7 mb-1 fw-semibold">{{ $result['holder_name'] }}</dd>
                            <dt class="col-5 text-muted">Certificate Type</dt><dd class="col-7 mb-1">{{ $result['certificate_type'] }}</dd>
                            <dt class="col-5 text-muted">Title</dt><dd class="col-7 mb-1">{{ $result['title'] }}</dd>
                            @if($result['program_name'])<dt class="col-5 text-muted">Program</dt><dd class="col-7 mb-1">{{ $result['program_name'] }}</dd>@endif
                            <dt class="col-5 text-muted">Issue Date</dt><dd class="col-7 mb-0">{{ $result['issue_date'] }}</dd>
                        </dl>
                    </div>
                @else
                    <div class="rounded-3 border p-3 small" style="background:#f8fafc;color:#475569;">
                        No publicly verifiable certificate matched code <strong>{{ $rawCode }}</strong>. Check the code carefully, or contact the issuing institution directly.
                    </div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection
