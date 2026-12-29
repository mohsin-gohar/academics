<x-app-layout title="My attendance history">
<div class="space-y-5"><div><h2 class="text-2xl font-bold">My attendance history</h2><p class="text-sm text-slate-600">Monthly recorded entries only. Unrecorded days are not treated as absences.</p></div>
<form method="GET" class="flex flex-wrap gap-3 items-end bg-white p-4 rounded-xl border border-slate-200"><div><label for="attendance-month" class="form-label">Month</label><input id="attendance-month" name="month" type="month" value="{{ $month }}" class="form-control" required></div><button class="btn btn-primary">View month</button></form>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
@foreach(['present'=>'Present','late'=>'Late','absent'=>'Absent','excused'=>'Excused'] as $state=>$label)<div class="bg-white p-4 rounded-xl border border-slate-200"><p class="text-sm">{{ $label }}</p><strong class="text-2xl">{{ $records->where('status',$state)->count() }}</strong></div>@endforeach
</div>
<section class="bg-white p-4 rounded-xl border border-slate-200"><h3 class="font-bold">Recorded attendance rate: {{ $percentage===null?'Not recorded':$percentage.'%' }}</h3><p class="text-sm">{{ $recorded }} recorded days in selected month.</p>
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">@foreach($days as $day)<div class="rounded-lg border border-slate-200 p-2 min-w-0"><strong class="block text-xs">{{ $day['date'] }}</strong><span class="text-xs {{ $day['state']==='absent'?'text-red-600':($day['state']?'text-teal-700':'text-slate-500') }}">{{ $day['state']?ucfirst($day['state']):'Not recorded' }}</span></div>@endforeach</div></section>
</div></x-app-layout>
