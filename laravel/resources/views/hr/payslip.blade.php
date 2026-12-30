<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payslip — {{ $item->user?->full_name }} ({{ $item->period?->label }})</title>
    @php $currency = \App\Services\InstitutionProfile::currency($item->school); @endphp
    <style>
        body { font: 14px system-ui, -apple-system, sans-serif; color: #14243b; background: #f4f6f9; margin: 0; padding: 24px; }
        .actions { max-width: 720px; margin: 0 auto 16px; display: flex; gap: 10px; }
        .actions button, .actions a { padding: 8px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #14243b; text-decoration: none; cursor: pointer; }
        .actions button { background: #14243b; color: #fff; border-color: #14243b; }
        main { max-width: 720px; margin: auto; background: #fff; border: 1px solid #cfd9e4; border-radius: 12px; padding: 32px; }
        h1 { margin: 0; font-size: 22px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 20px; margin: 20px 0; font-size: 13px; }
        .meta dt { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .meta dd { margin: 2px 0 0; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .net { font-size: 20px; font-weight: 800; background: #f8fafc; }
        .note { font-size: 11px; color: #64748b; margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 12px; }
        @media print { body { background: #fff; padding: 0; } .actions { display: none; } main { border: 0; border-radius: 0; padding: 0; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Print / Save PDF</button>
        <a href="{{ route('dashboard') }}">Back to Portal</a>
    </div>
    <main>
        <h1>{{ $item->school?->school_name }}</h1>
        <div style="color:#526476;font-size:12px;">Salary Slip &middot; Period: {{ $item->period?->label ?? $item->period?->period_month }}</div>

        <dl class="meta">
            <div><dt>Employee Name</dt><dd>{{ $item->user?->full_name }}</dd></div>
            <div><dt>Role</dt><dd>{{ ucwords(str_replace('_', ' ', (string) $item->user?->role)) }}</dd></div>
            <div><dt>Payment Status</dt><dd>{{ ucfirst($item->status) }}</dd></div>
            <div><dt>Paid Date</dt><dd>{{ $item->paid_at?->format('d M Y') ?? 'Not yet paid' }}</dd></div>
        </dl>

        <table>
            <thead><tr><th>Description</th><th style="text-align:right;">Amount ({{ $currency }})</th></tr></thead>
            <tbody>
                <tr><td>Gross Salary (Basic + Allowances)</td><td style="text-align:right;">{{ number_format((float) $item->gross_salary, 2) }}</td></tr>
                <tr><td>Configured Tax</td><td style="text-align:right;">-{{ number_format((float) $item->tax_amount, 2) }}</td></tr>
                @if((float) ($item->deductions ?? 0) > 0)
                <tr><td>Other Deductions</td><td style="text-align:right;">-{{ number_format((float) $item->deductions, 2) }}</td></tr>
                @endif
                <tr class="net"><td>Net Payable</td><td style="text-align:right;">{{ $currency }} {{ number_format((float) $item->net_salary, 2) }}</td></tr>
            </tbody>
        </table>

        @if($item->payment_reference)<p style="font-size:12px;margin-top:16px;"><strong>Reference:</strong> {{ $item->payment_reference }}</p>@endif
        <p class="note">Generated {{ now()->format('d M Y H:i') }} UTC from Academics ERP payroll records. This payslip reflects offline payroll disbursement.</p>
    </main>
</body>
</html>
