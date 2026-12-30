<x-app-layout title="Recognition and badges">
<div class="space-y-5"><div><h2 class="text-2xl font-bold">{{ $manage?'Campus recognition':'My achievements' }}</h2><p class="text-sm text-slate-600">Staff-verified badges, monthly quests and awards. School-only records; no public rankings.</p></div>
@if($manage && in_array(auth()->user()->role,['school_admin','admin'],true))
<section class="bg-white border border-slate-200 rounded-xl p-4">
<form method="POST" action="{{ route('recognition.settings') }}">@csrf
<input type="hidden" name="enabled" value="0"><label class="block"><input type="checkbox" name="enabled" value="1" @checked($enabled)> Enable school-controlled recognition and badges (optional)</label>
<input type="hidden" name="private_league_enabled" value="0"><label class="block"><input type="checkbox" name="private_league_enabled" value="1" @checked($league)> Allow students to see their own private rank, without other learners' identities.</label>
<button class="btn btn-sm btn-primary mt-2">Save recognition settings</button>
</form></section>@endif
@if(!$enabled)
<div class="bg-white rounded-xl border border-slate-200 p-5">Optional recognition is disabled for this school.</div>
@else
@if($manage)
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
<section class="bg-white border border-slate-200 rounded-xl p-4"><h3 class="font-bold">Create badge, quest or monthly award</h3>
<form method="POST" action="{{ route('recognition.create') }}" class="space-y-3 mt-3">@csrf
<label class="form-label">Name<input name="name" maxlength="100" required class="form-control"></label>
<label class="form-label">Type<select name="kind" class="form-select"><option value="badge">Badge</option><option value="quest">Quest</option><option value="monthly_award">Monthly award</option></select></label>
<label class="form-label">Criteria<textarea name="criteria" maxlength="1500" rows="3" required class="form-control"></textarea></label>
<label class="form-label">Points<input name="points" type="number" min="1" max="1000" required class="form-control"></label>
<button class="btn btn-primary">Create recognition</button></form></section>
<section class="bg-white border border-slate-200 rounded-xl p-4"><h3 class="font-bold">Award verified achievement</h3>
<form method="POST" action="{{ route('recognition.award') }}" class="space-y-3 mt-3">@csrf
<label class="form-label">Student<select name="student_id" required class="form-select"><option value="">Choose learner</option>@foreach($students as $child)<option value="{{ $child->id }}">{{ $child->full_name }} · {{ $child->student_number }}</option>@endforeach</select></label>
<label class="form-label">Recognition<select name="badge_id" required class="form-select"><option value="">Choose badge</option>@foreach($badges as $badge)<option value="{{ $badge->id }}">{{ $badge->name }} ({{ $badge->points }} pts)</option>@endforeach</select></label>
<button class="btn btn-primary">Record award this month</button></form>
<p class="text-xs text-slate-600 mt-2">One award per badge and learner per calendar month. Staff must verify criteria.</p>

</section></div>
<section class="bg-white rounded-xl border border-slate-200 p-4"><h3 class="font-bold">Staff-only monthly standings</h3>
<div class="overflow-x-auto"><table class="table table-sm"><thead><tr><th>Learner</th><th>Points this month</th></tr></thead><tbody>@forelse($leaderboard as $row)<tr><td>{{ $row->student?->full_name }}</td><td>{{ $row->total }}</td></tr>@empty<tr><td colspan="2">No awarded points.</td></tr>@endforelse</tbody></table></div></section>
@else
<div class="bg-white rounded-xl border border-slate-200 p-5"><p class="text-sm">My verified points this month</p><h3 class="text-3xl font-bold">{{ $ownPoints }}</h3>@if($ownRank!==null)<p>My private monthly rank: {{ $ownRank }}</p>@else<p class="text-sm text-slate-600">Rank is unavailable when the school has not enabled it or no points are recorded.</p>@endif</div>
@endif
<section class="bg-white rounded-xl border border-slate-200 p-4"><h3 class="font-bold">Recognition criteria</h3>@forelse($badges as $badge)<div class="border-t py-3"><strong>{{ $badge->name }}</strong> · {{ $badge->points }} points · {{ str_replace('_',' ',$badge->kind) }}<p class="text-sm whitespace-pre-wrap">{{ $badge->criteria }}</p></div>@empty<p>No recognition criteria created yet.</p>@endforelse</section>
<section class="bg-white rounded-xl border border-slate-200 p-4"><h3 class="font-bold">Award history</h3><div class="overflow-x-auto"><table class="table table-sm"><thead><tr>@if($manage)<th>Student</th>@endif<th>Award</th><th>Month</th><th>Points</th>@if($manage)<th>State</th>@endif</tr></thead><tbody>
@forelse($awards as $award)<tr>@if($manage)<td>{{ $award->student?->full_name }}</td>@endif<td>{{ $award->badge_name }}</td><td>{{ $award->period_start?->format('M Y') }}</td><td>{{ $award->points }}</td>@if($manage)<td>@if($award->revoked_at) Revoked @else<form method="POST" action="{{ route('recognition.revoke',$award->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Revoke</button></form>@endif</td>@endif</tr>@empty<tr><td colspan="{{ $manage ? 5 : 3 }}">No awards.</td></tr>@endforelse
</tbody></table></div>{{ $awards->links() }}</section>
@endif
</div></x-app-layout>
