<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ID Card — {{ $student->full_name }}</title>
    @php
        $primary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($student->school?->primary_color ?? '')) ? $student->school->primary_color : '#14243B';
        $secondary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($student->school?->secondary_color ?? '')) ? $student->school->secondary_color : '#168F8A';
        $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $student->full_name), 0, 2) ?: 'ST');
    @endphp
    <style>
        body { font: 13px system-ui, -apple-system, sans-serif; background: #eef2f6; color: #14243b; margin: 0; padding: 28px; }
        .actions { max-width: 720px; margin: 0 auto 20px; display: flex; gap: 10px; }
        .actions button, .actions a { padding: 8px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #14243b; text-decoration: none; cursor: pointer; }
        .actions button { background: #14243b; color: #fff; border-color: #14243b; }
        .cards { display: flex; flex-wrap: wrap; gap: 24px; justify-content: center; }
        .card { width: 340px; min-height: 215px; background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 10px 28px rgba(15,23,42,.12); border: 1px solid #d5dde7; display: flex; flex-direction: column; }
        .card-head { background: {{ $primary }}; color: #fff; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; }
        .card-head h1 { font-size: 15px; margin: 0; line-height: 1.2; }
        .card-head small { font-size: 10px; opacity: .85; text-transform: uppercase; letter-spacing: .05em; }
        .accent-bar { height: 4px; background: {{ $secondary }}; }
        .card-body { padding: 16px 18px; display: flex; gap: 14px; align-items: center; flex: 1; }
        .photo { width: 68px; height: 78px; border-radius: 10px; background: {{ $secondary }}; color: #fff; display: grid; place-items: center; font-size: 24px; font-weight: 800; flex-shrink: 0; }
        .info h2 { font-size: 16px; margin: 0 0 6px; }
        .info div { font-size: 11.5px; color: #475569; margin-bottom: 3px; }
        .info strong { color: #0f172a; }
        .card-foot { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 8px 18px; font-size: 10.5px; color: #475569; display: flex; justify-content: space-between; }
        .back-body { padding: 16px 18px; font-size: 11.5px; color: #334155; line-height: 1.5; flex: 1; }
        @media print { body { background: #fff; padding: 12px; } .actions { display: none; } .card { box-shadow: none; break-inside: avoid; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Print ID Card</button>
        <a href="{{ route('dashboard') }}">Back to Portal</a>
    </div>

    <div class="cards">
        <section class="card">
            <div class="card-head">
                <div>
                    <small>{{ \App\Services\InstitutionProfile::typeLabel($student->school) }} ID Card</small>
                    <h1>{{ $student->school?->school_name }}</h1>
                </div>
                <small>{{ $student->school?->school_code }}</small>
            </div>
            <div class="accent-bar"></div>
            <div class="card-body">
                <div class="photo">{{ $initials }}</div>
                <div class="info">
                    <h2>{{ $student->full_name }}</h2>
                    <div><strong>ID:</strong> {{ $student->student_number }}</div>
                    <div><strong>Role:</strong> {{ $labels['learner'] }}</div>
                    <div><strong>{{ $labels['program'] }}:</strong> {{ $student->program?->program_name ?? 'General' }}</div>
                    @if($student->currentTerm)<div><strong>{{ $labels['term'] }}:</strong> {{ $student->currentTerm->name }}</div>@endif
                    <div><strong>Status:</strong> {{ $student->status }}</div>
                </div>
            </div>
            <div class="card-foot">
                <span>Issued: {{ ($student->enrollment_date ?? now())->format('M Y') }}</span>
                <span>Valid Thru: {{ $validUntil->format('M Y') }}</span>
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <div><small>Official Card Terms</small><h1>{{ $student->school?->school_name }}</h1></div>
            </div>
            <div class="accent-bar"></div>
            <div class="back-body">
                <p style="margin-top:0;">This card identifies the holder as a registered {{ strtolower($labels['learner']) }} of <strong>{{ $student->school?->school_name }}</strong>. It is non-transferable and remains the property of the institution.</p>
                <p style="margin-bottom:4px;"><strong>If found, please return to:</strong></p>
                <div>{{ $student->school?->school_address ?: 'Main Administration Office' }}</div>
                @if($student->school?->school_phone)<div>Tel: {{ $student->school->school_phone }}</div>@endif
                @if($student->school?->school_email)<div>Email: {{ $student->school->school_email }}</div>@endif
            </div>
            <div class="card-foot">
                <span>Authorized Signatory</span>
                <span>ID: {{ $student->student_number }}</span>
            </div>
        </section>
    </div>
</body>
</html>
