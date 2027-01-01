<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $labels['credential'] }} — {{ $transcript['student']->full_name }}</title>
    <style>
        body { font: 14px system-ui, -apple-system, sans-serif; color: #14243b; background: #f4f6f9; margin: 0; padding: 24px; }
        .actions { max-width: 860px; margin: 0 auto 16px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
        .actions button, .actions a, .actions select { padding: 8px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #14243b; text-decoration: none; font-size: 13px; cursor: pointer; }
        .actions button.primary { background: #14243b; color: #fff; border-color: #14243b; }
        main { max-width: 860px; margin: auto; background: #fff; border: 1px solid #cfd9e4; border-radius: 12px; padding: 32px; }
        .header { display: flex; justify-content: space-between; gap: 16px; border-bottom: 3px solid {{ preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($transcript['school']?->primary_color ?? '')) ? $transcript['school']->primary_color : '#14243b' }}; padding-bottom: 16px; margin-bottom: 20px; }
        .header h1 { margin: 0 0 4px; font-size: 24px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; background: #e8eef6; color: #14243b; }
        .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px 18px; margin-bottom: 22px; font-size: 13px; }
        .meta dt { color: #526476; font-weight: 600; font-size: 11px; text-transform: uppercase; }
        .meta dd { margin: 2px 0 0; font-weight: 600; }
        .summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 18px 0 24px; }
        .summary .box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; }
        .summary .lbl { font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .summary .val { font-size: 20px; font-weight: 800; margin-top: 3px; }
        h2 { font-size: 15px; margin: 22px 0 8px; padding-bottom: 4px; border-bottom: 1px solid #e2e8f0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 13px; }
        th, td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; font-size: 11px; text-transform: uppercase; color: #475569; }
        .signatures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px; margin-top: 42px; text-align: center; font-size: 12px; color: #475569; }
        .sig-line { border-top: 1px solid #334155; padding-top: 6px; margin-top: 34px; }
        .note { font-size: 11px; color: #64748b; margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 12px; }
        @media print { body { background: #fff; padding: 0; } .actions { display: none; } main { border: 0; border-radius: 0; padding: 0; max-width: 100%; } }
        @media (max-width: 640px) { main { padding: 16px; } .meta, .summary, .signatures { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
    <div class="actions">
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="primary" onclick="window.print()">Print / Save PDF</button>
            <a href="{{ route('dashboard') }}">Back to Portal</a>
        </div>
        @if($terms->isNotEmpty())
            <form method="GET" style="display:flex;gap:6px;align-items:center;">
                <select name="term_id" onchange="this.form.submit()">
                    <option value="">All {{ $labels['terms'] }}</option>
                    @foreach($terms as $term)
                        <option value="{{ $term->id }}" @selected($termId === $term->id)>{{ $term->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <main>
        <div class="header">
            <div>
                <span class="badge">{{ \App\Services\InstitutionProfile::typeLabel($transcript['school']) }} · {{ $labels['credential'] }}</span>
                <h1>{{ $transcript['school']?->school_name }}</h1>
                <div style="font-size:12px;color:#526476;">Code: {{ $transcript['school']?->school_code }} @if($transcript['school']?->school_address) · {{ $transcript['school']->school_address }} @endif</div>
            </div>
            <div style="text-align:right;font-size:12px;color:#526476;">
                <div><strong>Issued:</strong> {{ now()->format('d M Y') }}</div>
                <div><strong>Scale:</strong> {{ \App\Services\InstitutionProfile::GRADING_MODES[$transcript['grading_mode']] ?? $transcript['grading_mode'] }}</div>
            </div>
        </div>

        <dl class="meta">
            <div><dt>{{ $labels['learner'] }} Name</dt><dd>{{ $transcript['student']->full_name }}</dd></div>
            <div><dt>Registration / ID</dt><dd>{{ $transcript['student']->student_number }}</dd></div>
            <div><dt>Status</dt><dd>{{ $transcript['student']->status }}</dd></div>
            <div><dt>{{ $labels['program'] }}</dt><dd>{{ $transcript['student']->program?->program_name ?? '—' }}</dd></div>
            <div><dt>Current {{ $labels['term'] }}</dt><dd>{{ $transcript['student']->currentTerm?->name ?? '—' }}</dd></div>
            <div><dt>Enrollment Date</dt><dd>{{ $transcript['student']->enrollment_date?->format('d M Y') ?? '—' }}</dd></div>
        </dl>

        @if($transcript['has_legacy_estimates'])
            <p class="note"><strong>Historical policy not recorded:</strong> older grades are preserved when recorded; derived credits, points and outcomes use the current scale as estimates, not verified historical values. A conflicting recorded grade has no verified points or outcome.</p>
        @endif
        @if($transcript['mixed_policies'])
            <p class="note">Different grading policies are present. Combined GPA and overall grade are not calculated across incomparable policies.</p>
        @endif
        @if($transcript['has_recorded_overrides'])
            <p class="note">A recorded grade differs from the numeric grading band. The recorded grade is retained; an overall mark-derived grade is withheld.</p>
        @endif
        <div class="summary">
            <div class="box"><div class="lbl">CGPA / Points</div><div class="val">{{ $transcript['summary']['cgpa'] !== null ? number_format($transcript['summary']['cgpa'], 2) : '—' }}</div></div>
            <div class="box"><div class="lbl">Overall %</div><div class="val">{{ $transcript['summary']['overall_percentage'] !== null ? number_format($transcript['summary']['overall_percentage'], 1).'%' : '—' }}</div></div>
            <div class="box"><div class="lbl">Credits Earned</div><div class="val">{{ $transcript['summary']['credits_earned'] ?? '—' }} / {{ $transcript['summary']['credits_attempted'] }}</div></div>
            <div class="box"><div class="lbl">Overall Grade</div><div class="val">{{ $transcript['summary']['overall_grade'] ?? '—' }}</div></div>
        </div>

        @forelse($transcript['terms'] as $termGroup)
            <h2>{{ $termGroup['term_name'] }}
                <span style="float:right;font-weight:600;font-size:12px;color:#475569;">
                    @if($termGroup['sgpa'] !== null) SGPA: {{ number_format($termGroup['sgpa'], 2) }} · @endif
                    @if($termGroup['percentage'] !== null) {{ number_format($termGroup['percentage'], 1) }}% · @endif
                    Credits: {{ $termGroup['credits_earned'] ?? '—' }}/{{ $termGroup['credits_attempted'] }}
                </span>
            </h2>
            <table>
                <thead>
                    <tr><th>Code</th><th>Subject / Exam</th><th>Cr</th><th>Marks</th><th>%</th><th>Grade</th><th>GP</th><th>Outcome</th></tr>
                </thead>
                <tbody>
                    @foreach($termGroup['rows'] as $row)
                        <tr>
                            <td>{{ $row['subject_code'] }}</td>
                            <td>{{ $row['subject_name'] }} <small style="color:#64748b;">({{ $row['exam']?->title }})</small></td>
                            <td>{{ $row['credits'] }}</td>
                            <td>{{ $row['marks_obtained'] !== null ? number_format($row['marks_obtained'], 2).' / '.number_format($row['max_marks'], 2) : 'AB' }}</td>
                            <td>{{ $row['percentage'] !== null ? number_format($row['percentage'], 1).'%' : '—' }}</td>
                            <td><strong>{{ $row['grade_letter'] }}</strong>@if(!$row['policy_frozen']) <small>(legacy)</small>@elseif($row['recorded_override']) <small>(recorded)</small>@endif</td>
                            <td>{{ $row['grade_points'] !== null ? number_format($row['grade_points'], 2) : '—' }}</td>
                            <td>{{ $row['status_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <p style="padding:18px;background:#f8fafc;border-radius:8px;color:#475569;">No published examination results are recorded yet for this selection.</p>
        @endforelse

        @if($transcript['summary']['daily_attendance_total'] > 0 || $transcript['summary']['course_attendance_total'] > 0)
            <h2>Attendance Summary</h2>
            <table>
                <tbody>
                    @if($transcript['summary']['daily_attendance_total'] > 0)
                        <tr><td>Daily Attendance ({{ $transcript['summary']['daily_attendance_total'] }} recorded days)</td><td><strong>{{ $transcript['summary']['daily_attendance_rate'] }}%</strong></td></tr>
                    @endif
                    @if($transcript['summary']['course_attendance_total'] > 0)
                        <tr><td>Course / Lecture Attendance ({{ $transcript['summary']['course_attendance_total'] }} recorded sessions)</td><td><strong>{{ $transcript['summary']['course_attendance_rate'] }}%</strong></td></tr>
                    @endif
                </tbody>
            </table>
        @endif

        <div class="signatures">
            <div><div class="sig-line">Controller of Examinations</div></div>
            <div><div class="sig-line">{{ $labels['head'] }}</div></div>
            <div><div class="sig-line">Official Seal</div></div>
        </div>

        <p class="note">Only published, completed examination records are included above. For new publications, grading scales and credits are retained as published. Generated {{ now()->format('d M Y H:i') }} UTC from Academics ERP.</p>
    </main>
</body>
</html>
