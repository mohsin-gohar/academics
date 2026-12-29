<x-app-layout title="Campus activities">
    <div class="space-y-5">
        <div><h2 class="text-2xl font-bold">Workshops, events &amp; lab reservations</h2><p class="text-sm text-slate-600">Internal campus sessions with limited seats. No payments or external registrations.</p></div>
        @if($manage)
        <details class="bg-white p-4 border border-slate-200 rounded-xl">
            <summary class="font-semibold cursor-pointer">Schedule an activity</summary>
            <form method="POST" action="{{ route('campus-activities.create') }}" class="row g-3 mt-2">@csrf
                <div class="col-md-6"><label class="form-label" for="activity-title">Title</label><input id="activity-title" name="title" required maxlength="150" class="form-control"></div>
                <div class="col-md-3"><label class="form-label" for="activity-type">Type</label><select id="activity-type" name="category" class="form-select"><option value="workshop">Workshop</option><option value="lab">Lab</option><option value="event">Event</option></select></div>
                <div class="col-md-3"><label class="form-label" for="activity-capacity">Seats</label><input id="activity-capacity" type="number" min="1" max="5000" name="capacity" required class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="activity-resource">Room/resource</label><input id="activity-resource" name="resource_label" required maxlength="100" class="form-control" placeholder="e.g. Lab A"></div>
                <div class="col-md-6"><label class="form-label" for="activity-timezone">Local time zone</label><select id="activity-timezone" name="timezone" class="form-select">@foreach(DateTimeZone::listIdentifiers() as $zone)<option value="{{ $zone }}" @selected($zone==='Asia/Karachi')>{{ $zone }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="activity-start">Start (selected time zone)</label><input id="activity-start" type="datetime-local" name="starts_at" required class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="activity-end">End (selected time zone)</label><input id="activity-end" type="datetime-local" name="ends_at" required class="form-control"></div>
                <div class="col-12"><label class="form-label" for="activity-desc">Description</label><textarea id="activity-desc" name="description" maxlength="2000" rows="3" class="form-control"></textarea></div>
                <div class="col-12"><button class="btn btn-primary">Schedule activity</button></div>
            </form>
        </details>
        @elseif(!$student)
        <p class="bg-white px-4 py-3 rounded-xl border border-slate-200">A linked active learner profile is required to reserve a seat.</p>
        @endif
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @forelse($sessions as $session)
            <section class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="flex justify-between gap-3"><span class="badge text-bg-light">{{ ucfirst($session->category) }}</span><span class="text-sm">{{ ucfirst($session->status) }}</span></div>
                <h3 class="text-lg font-bold mt-3">{{ $session->title }}</h3><p class="text-sm text-slate-600 whitespace-pre-wrap">{{ $session->description }}</p>
                <dl class="text-sm mb-3"><dt>Room/resource</dt><dd>{{ $session->resource_label }}</dd><dt>Session time</dt><dd>{{ $session->localTime() }}</dd><dt>Seats</dt><dd>{{ $session->reserved_count }} / {{ $session->capacity }} reserved · {{ max(0,$session->capacity-$session->reserved_count) }} available</dd></dl>
                @if($manage)
                    <a href="{{ route('campus-activities.roster',$session->id) }}" class="btn btn-outline-primary">Roster</a>
                    @if($session->status==='scheduled'&&$session->starts_at->isFuture())<form method="POST" action="{{ route('campus-activities.cancel',$session->id) }}" class="inline">@csrf<button class="btn btn-outline-danger">Cancel session</button></form>@endif
                @elseif($student && in_array($session->id,$booked,true))
                    <p class="font-semibold text-teal-700">Your seat is reserved.</p><form method="POST" action="{{ route('campus-activities.release',$session->id) }}">@csrf<button class="btn btn-outline-secondary">Cancel my booking</button></form>
                @elseif($student && $session->reserved_count<$session->capacity)
                    <form method="POST" action="{{ route('campus-activities.reserve',$session->id) }}">@csrf<button class="btn btn-primary">Reserve free seat</button></form>
                @else <span class="text-sm text-slate-600">No seats available or learner profile missing.</span>@endif
            </section>
        @empty<div class="bg-white rounded-xl border border-slate-200 p-5">No matching activity sessions.</div>@endforelse
        </div>
        {{ $sessions->links() }}
    </div>
</x-app-layout>
