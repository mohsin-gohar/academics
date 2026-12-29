<x-app-layout title="Career and placement">
<div class="space-y-5"><div><h2 class="text-2xl font-bold">Career &amp; placement portal</h2><p class="text-sm text-slate-600">Optional internal institute workflow for eligible adult learners, not an external job service.</p></div>
@if($manage && in_array(auth()->user()->role,['school_admin','admin'],true))
<section class="bg-white p-4 rounded-xl border border-slate-200"><form method="POST" action="{{ route('career.settings') }}">@csrf<input type="hidden" name="enabled" value="0"><label><input type="checkbox" name="enabled" value="1" @checked($enabled)> Enable career portal for eligible adult learners in this campus</label><p class="text-sm text-slate-600">Disabled by default. Private applications are available only to authorized campus staff; no data is sent to employers automatically.</p><button class="btn btn-primary">Save setting</button></form></section>
@endif
@if(!$enabled)
<div class="bg-white rounded-xl border border-slate-200 p-5">Career portal is not enabled for this campus.</div>
@elseif(!$manage && !$student)
<div class="bg-white rounded-xl border border-slate-200 p-5">Career tools require an eligible adult learner profile. Contact the campus team if your profile needs correction.</div>
@else
@if($manage)
<details class="bg-white border border-slate-200 p-4 rounded-xl"><summary class="font-semibold cursor-pointer">Post internal opportunity</summary>
<form method="POST" action="{{ route('career.create') }}" class="row g-3 mt-2">@csrf
<div class="col-md-6"><label class="form-label">Title<input name="title" required maxlength="150" class="form-control"></label></div>
<div class="col-md-6"><label class="form-label">Organization<input name="organization" required maxlength="150" class="form-control"></label></div>
<div class="col-md-6"><label class="form-label">Location<input name="location" maxlength="150" class="form-control"></label></div>
<div class="col-md-6"><label class="form-label">Deadline<input type="date" name="deadline" required min="{{ today()->format('Y-m-d') }}" class="form-control"></label></div>
<div class="col-12"><label class="form-label">Description<textarea name="description" required maxlength="3000" rows="3" class="form-control"></textarea></label></div>
<div class="col-12"><button class="btn btn-primary">Post opportunity</button></div></form></details>
@else
<details class="bg-white border border-slate-200 p-4 rounded-xl" @if(!$profile) open @endif><summary class="font-semibold cursor-pointer">My private CV</summary>
<form method="POST" action="{{ route('career.profile') }}" class="space-y-3 mt-2">@csrf
<label class="form-label">Professional headline<input name="headline" required maxlength="150" value="{{ $profile?->headline }}" class="form-control"></label>
@foreach(['skills'=>'Skills','education'=>'Education','projects'=>'Projects','experience'=>'Experience'] as $key=>$label)
<label class="form-label block">{{ $label }}<textarea name="{{ $key }}" maxlength="{{ in_array($key,['skills','education'])?2000:3000 }}" rows="3" @if(in_array($key,['skills','education']))required @endif class="form-control">{{ $profile?->$key }}</textarea></label>
@endforeach
<button class="btn btn-primary">Save private CV</button>@if($profile)<a class="btn btn-outline-primary" href="{{ route('career.cv') }}">Print my CV</a>@endif
</form><p class="text-sm text-slate-600 mt-2">Your CV stays private unless you explicitly submit it for an internal opportunity.</p></details>
@endif
<h3 class="font-bold">Opportunities</h3>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
@forelse($opportunities as $job)
<section class="bg-white border border-slate-200 rounded-xl p-4"><h3 class="font-bold">{{ $job->title }}</h3><p class="text-sm text-slate-600">{{ $job->organization }} · {{ $job->location ?? 'Location not specified' }} · Deadline {{ $job->deadline?->format('d M Y') }}</p><p class="whitespace-pre-wrap">{{ $job->description }}</p>
@if($manage)
<p class="text-sm">{{ ucfirst($job->status) }} · {{ $job->applications_count }} application records</p>
@if($job->status==='open')<form method="POST" action="{{ route('career.close',$job->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Close posting</button></form>@endif
@elseif($profile)
<details><summary class="cursor-pointer font-semibold text-primary">Apply internally</summary><form method="POST" action="{{ route('career.apply',$job->id) }}" class="space-y-2 mt-2">@csrf
<label class="form-label">Optional cover note<textarea name="cover_note" maxlength="2000" rows="2" class="form-control"></textarea></label>
<label><input name="share_internal" value="1" type="checkbox" required> Share my current CV with authorized campus placement staff only.</label><button class="btn btn-sm btn-primary">Submit internal application</button></form></details>
@else<p class="text-sm">Save a CV to apply internally.</p>@endif</section>
@empty<p>No opportunities.</p>@endforelse</div>{{ $opportunities->links() }}
<h3 class="font-bold">Application records</h3>
@forelse($applications as $application)
<section class="bg-white border border-slate-200 rounded-xl p-4"><h3 class="font-semibold">{{ $application->opportunity?->title }} @if($manage) · {{ $application->student?->full_name }} @endif</h3><span class="badge text-bg-light">{{ ucfirst($application->status) }}</span>
@if($manage && $application->status!=='withdrawn')
<details class="mt-2"><summary class="cursor-pointer">Submitted CV snapshot (internal)</summary>@foreach($application->profile_snapshot as $label=>$value)<h4 class="font-semibold mt-2">{{ ucfirst($label) }}</h4><p class="whitespace-pre-wrap text-sm">{{ $value }}</p>@endforeach @if($application->cover_note)<p class="whitespace-pre-wrap text-sm">Note: {{ $application->cover_note }}</p>@endif</details>
@php($options=['submitted'=>['review','rejected'],'review'=>['shortlisted','rejected'],'shortlisted'=>['placed','rejected']][$application->status]??[])
@if($options)<form method="POST" action="{{ route('career.decide',$application->id) }}" class="flex gap-2 mt-2">@csrf<select name="status" class="form-select w-auto">@foreach($options as $state)<option value="{{ $state }}">{{ ucfirst($state) }}</option>@endforeach</select><button class="btn btn-sm btn-primary">Update status</button></form>@endif
@elseif(!$manage && in_array($application->status,['submitted','review','shortlisted'],true))
<form method="POST" action="{{ route('career.withdraw',$application->id) }}" class="mt-2">@csrf<button class="btn btn-sm btn-outline-secondary">Withdraw application</button></form>
@endif</section>
@empty<p>No applications yet.</p>@endforelse
{{ $applications->links() }}
@endif
</div></x-app-layout>
