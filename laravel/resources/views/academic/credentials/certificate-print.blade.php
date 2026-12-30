<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $cert->title }} — {{ $cert->certificate_number }}</title>
    @php
        $primary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($cert->school?->primary_color ?? '')) ? $cert->school->primary_color : '#14243B';
        $secondary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($cert->school?->secondary_color ?? '')) ? $cert->school->secondary_color : '#B8892E';
    @endphp
    <style>
        body { font: 15px Georgia, "Times New Roman", serif; background: #eef1f5; color: #14243b; margin: 0; padding: 24px; }
        .actions { max-width: 900px; margin: 0 auto 16px; display: flex; gap: 10px; font-family: system-ui, sans-serif; }
        .actions button, .actions a { padding: 8px 16px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #14243b; text-decoration: none; cursor: pointer; }
        .actions button { background: #14243b; color: #fff; border-color: #14243b; }
        .certificate { max-width: 900px; margin: auto; background: #fff; padding: 18px; border: 6px double {{ $primary }}; box-shadow: 0 12px 32px rgba(15,23,42,.12); position: relative; }
        .inner { border: 2px solid {{ $secondary }}; padding: 44px 48px; text-align: center; }
        .inst-type { font-family: system-ui, sans-serif; font-size: 11px; text-transform: uppercase; letter-spacing: .14em; color: {{ $secondary }}; font-weight: 700; }
        .school-name { font-size: 32px; color: {{ $primary }}; margin: 8px 0 6px; font-weight: bold; }
        .cert-type { font-family: system-ui, sans-serif; font-size: 13px; text-transform: uppercase; letter-spacing: .16em; color: #475569; margin: 22px 0 10px; }
        .presented { font-style: italic; font-size: 16px; color: #475569; margin-bottom: 10px; }
        .holder { font-size: 38px; color: {{ $primary }}; border-bottom: 2px solid {{ $secondary }}; display: inline-block; padding: 0 28px 6px; margin-bottom: 18px; }
        .title { font-size: 20px; font-weight: bold; margin: 12px 0; }
        .desc { max-width: 640px; margin: 10px auto 26px; font-size: 15px; line-height: 1.6; color: #334155; }
        .sigs { display: flex; justify-content: space-between; margin-top: 44px; padding: 0 24px; font-family: system-ui, sans-serif; font-size: 12px; color: #475569; }
        .sig { width: 200px; border-top: 1px solid #334155; padding-top: 8px; }
        .meta { margin-top: 30px; font-family: system-ui, sans-serif; font-size: 11px; color: #64748b; display: flex; justify-content: space-between; }
        .watermark { position: absolute; inset: 0; display: grid; place-items: center; font-family: system-ui, sans-serif; font-size: 72px; font-weight: 900; color: rgba(220,38,38,.18); transform: rotate(-20deg); pointer-events: none; letter-spacing: .18em; }
        @media print { body { background: #fff; padding: 0; } .actions { display: none; } .certificate { box-shadow: none; max-width: 100%; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Print / Save PDF</button>
        <a href="{{ route('credentials.certificates.index') }}">Back to Certificates</a>
    </div>

    <div class="certificate">
        @if($cert->status === 'Revoked')
            <div class="watermark">REVOKED</div>
        @endif
        <div class="inner">
            <div class="inst-type">{{ \App\Services\InstitutionProfile::typeLabel($cert->school) }}</div>
            <div class="school-name">{{ $cert->school?->school_name }}</div>
            @if($cert->school?->school_address)<div style="font-family:system-ui,sans-serif;font-size:12px;color:#64748b;">{{ $cert->school->school_address }}</div>@endif

            <div class="cert-type">{{ \App\Models\StudentCertificate::TYPES[$cert->certificate_type] ?? $cert->certificate_type }}</div>
            <div class="presented">This is proudly presented to</div>
            <div class="holder">{{ $cert->student?->full_name }}</div>
            <div style="font-family:system-ui,sans-serif;font-size:12px;color:#64748b;margin-bottom:14px;">ID: {{ $cert->student?->student_number }} @if($cert->program) · {{ $cert->program->program_name }} @endif</div>

            <div class="title">{{ $cert->title }}</div>
            <p class="desc">{{ $cert->description ?: 'In recognition of meeting the required academic and institutional standards on the date stated below.' }}</p>

            <div class="sigs">
                <div class="sig">Issued Date: {{ $cert->issue_date?->format('d M Y') }}</div>
                <div class="sig">{{ $labels['head'] }}</div>
            </div>

            <div class="meta">
                <span>Certificate No: <strong>{{ $cert->certificate_number }}</strong></span>
                <span>Verification Code: <strong>{{ $cert->verification_code }}</strong></span>
            </div>
        </div>
    </div>
</body>
</html>
