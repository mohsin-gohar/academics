<x-app-layout title="Campus targets">
<div class="space-y-5"><div><h2 class="text-2xl font-bold">Campus performance targets</h2><p class="text-sm text-slate-600">Configured campus targets vs. recorded results. No default or invented targets.</p></div>
<form method="GET" class="bg-white p-3 rounded-xl border border-slate-200 flex gap-3 items-end"><div><label for="target-month" class="form-label">Month</label><input id="target-month" name="month" type="month" value="{{ $month }}" required class="form-control"></div><button class="btn btn-outline-primary">Show</button></form>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
@foreach($rows as $metric=>$row)
<section class="bg-white p-4 border border-slate-200 rounded-xl"><h3 class="font-bold">{{ $row['label'] }}</h3>
<p class="text-sm">Target: {{ $row['target']===null?'Not set':number_format($row['target'],2).' '.$row['unit'] }}</p>
<p class="font-semibold">Actual: {{ $row['actual']===null?'Not recorded':number_format($row['actual'],2).' '.$row['unit'] }}</p>
@if($row['progress']!==null)<progress class="w-full" max="100" value="{{ min(100,$row['progress']) }}" aria-label="Target achievement">{{ $row['progress'] }}%</progress><p class="text-sm">{{ $row['progress'] }}% of target</p>@endif
@if($manage && $month>=today()->format('Y-m') && $month<=today()->addMonths(12)->format('Y-m'))
<form method="POST" action="{{ route('campus-targets.store') }}" class="space-y-2 mt-3">@csrf
<input type="hidden" name="metric" value="{{ $metric }}"><input type="hidden" name="month" value="{{ $month }}">
<label class="form-label">Set {{ $row['unit'] }} target<input name="target" type="number" step="{{ $metric==='enrollments'?'1':'.01' }}" min="{{ $metric==='enrollments'?'1':'.01' }}" max="{{ $metric==='attendance_rate'?'100':'99999999999.99' }}" value="{{ $row['target'] }}" required class="form-control"></label><button class="btn btn-sm btn-primary">Save target</button></form>@endif
</section>
@endforeach</div>
<p class="text-sm text-slate-600">Attendance uses only recorded entries (present or late). Receipts use payment dates. Enrollment count uses admissions enrolled in the month. Past targets are read-only.</p>
</div></x-app-layout>
