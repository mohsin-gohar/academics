<x-app-layout title="Student support">
    <div class="space-y-5"><div><h2 class="text-2xl font-bold">Student support desk</h2><p class="text-sm text-slate-600">Private learning support, complaints, feedback and class transfer requests. Transfers are reviewed separately from actual enrollment changes.</p></div>
        @unless($manage)
        <details class="bg-white p-4 rounded-xl border border-slate-200"><summary class="cursor-pointer font-semibold">New support request</summary><form method="POST" action="{{ route('student-support.submit') }}" class="space-y-3 mt-3">@csrf
            <label class="form-label">Learner<select name="student_id" required class="form-select">@foreach($children as $child)<option value="{{ $child->id }}">{{ $child->full_name }}</option>@endforeach</select></label>
            <label class="form-label">Category<select name="category" class="form-select"><option value="academic_support">Academic support</option><option value="administrative">Administrative request</option><option value="concern">Concern or complaint</option><option value="feedback">Feedback</option><option value="class_transfer">Class or section transfer request</option></select></label>
            <label class="form-label">Subject<input name="subject" required maxlength="150" class="form-control"></label>
            <label class="form-label block">Details<textarea name="description" required minlength="10" maxlength="3000" rows="4" class="form-control"></textarea></label>
            <button class="btn btn-primary" @disabled($children->isEmpty())>Submit private request</button>
        </form></details>
        @endunless
        @forelse($tickets as $ticket)
        <section class="bg-white border border-slate-200 rounded-xl p-4"><div class="flex flex-wrap justify-between gap-3"><h3 class="font-bold">{{ $ticket->subject }}</h3><span class="badge text-bg-light">{{ ucfirst($ticket->status) }}</span></div>
            <p class="text-sm text-slate-600">{{ $ticket->student?->full_name }} · {{ str_replace('_',' ',$ticket->category) }} · {{ $ticket->created_at?->format('d M Y') }}</p>
            <p class="whitespace-pre-wrap">{{ $ticket->description }}</p>
            @if($ticket->staff_response)<p class="p-3 bg-slate-50 rounded whitespace-pre-wrap">Campus response: {{ $ticket->staff_response }}</p>@endif
            @if($manage && in_array($ticket->status,['open','review'],true))
            <details><summary class="cursor-pointer font-semibold">Review or respond</summary>
                <form method="POST" action="{{ route('student-support.update',$ticket->id) }}" class="space-y-3 mt-2">@csrf @method('PATCH')
                    <label class="form-label">Assigned staff<select name="assigned_to" class="form-select"><option value="">Unassigned</option>@foreach($owners as $owner)<option value="{{ $owner->id }}" @selected($owner->id===$ticket->assigned_to)>{{ $owner->full_name }}</option>@endforeach</select></label>
                    <label class="form-label">Status<select name="status" class="form-select">@foreach(['open','review','resolved','rejected'] as $state)<option value="{{ $state }}" @selected($ticket->status===$state)>{{ ucfirst($state) }}</option>@endforeach</select></label>
                    <label class="form-label block">Response (required when closing)<textarea name="staff_response" maxlength="2000" rows="3" class="form-control">{{ $ticket->staff_response }}</textarea></label>
                    <button class="btn btn-primary">Save decision</button>
                </form>
            </details>
            @elseif(!$manage && $ticket->status==='open')<form method="POST" action="{{ route('student-support.cancel',$ticket->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Withdraw request</button></form>@endif
        </section>
        @empty<div class="bg-white p-4 rounded-xl border border-slate-200">No support requests.</div>@endforelse
        {{ $tickets->links() }}
    </div>
</x-app-layout>
