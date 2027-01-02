<x-app-layout title="Admissions follow-ups">
    <div class="space-y-5">
        <div class="flex flex-wrap justify-between gap-3 items-center">
            <div><h2 class="text-2xl font-bold">Admissions follow-ups</h2><p class="text-sm text-slate-600">Campus-only enquiries, counselling and next steps. This does not send communications or create student accounts.</p></div>
            <a href="{{ route('admissions.index') }}" class="btn btn-outline-primary">Admissions desk</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach(['open'=>'Open follow-ups','due'=>'Due now','unassigned'=>'Needs assignment','converted'=>'Linked applications'] as $key=>$label)
                <a href="{{ route('admission-followups.index', ['filter'=>$key]) }}" class="bg-white rounded-xl border border-slate-200 p-4">
                    <div class="text-sm text-slate-600">{{ $label }}</div><strong class="text-2xl text-[#14243B]">{{ $counts[$key] }}</strong>
                </a>
            @endforeach
        </div>
        <details class="bg-white border border-slate-200 rounded-xl p-4">
            <summary class="font-semibold cursor-pointer">Add manual enquiry</summary>
            <form action="{{ route('admission-followups.store') }}" method="POST" class="row g-3 mt-2">@csrf
                <div class="col-md-6"><label class="form-label" for="lead-name">Contact name</label><input id="lead-name" name="contact_name" class="form-control" required maxlength="100"></div>
                <div class="col-md-6"><label class="form-label" for="lead-email">Contact email</label><input id="lead-email" name="contact_email" type="email" class="form-control" maxlength="150"></div>
                <div class="col-md-6"><label class="form-label" for="lead-phone">Contact phone</label><input id="lead-phone" name="contact_phone" class="form-control" maxlength="30"></div>
                <div class="col-md-6"><label class="form-label" for="lead-interest">Class or program interest</label><input id="lead-interest" name="interest" class="form-control" maxlength="150"></div>
                <div class="col-12"><button class="btn btn-primary">Record enquiry</button></div>
            </form>
        </details>
        <form method="GET" action="{{ route('admission-followups.index') }}" class="bg-white rounded-xl border border-slate-200 p-3 flex flex-wrap gap-2 items-end">
            <div><label for="lead-search" class="form-label">Search enquiries</label><input id="lead-search" name="q" value="{{ $search }}" class="form-control" maxlength="100"></div>
            <div><label for="lead-filter" class="form-label">Filter</label><select id="lead-filter" name="filter" class="form-select"><option value="">All</option>@foreach(['due','unassigned','open','converted','closed'] as $option)<option value="{{ $option }}" @selected($filter===$option)>{{ $option==='unassigned' ? 'Needs assignment' : ucfirst($option) }}</option>@endforeach</select></div>
            <button class="btn btn-outline-primary">Apply filters</button>
        </form>
        @forelse($leads as $lead)
            <section class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="flex flex-wrap justify-between items-start gap-2 mb-3">
                    <div><h3 class="text-lg font-bold">{{ $lead->contact_name }}</h3><p class="text-sm text-slate-600">{{ $lead->contact_email ?? 'No email' }} · {{ $lead->contact_phone ?? 'No phone' }}<br>{{ $lead->interest ?? 'Not specified' }}</p></div>
                    <div class="text-right text-sm"><span class="badge text-bg-light">{{ ucfirst($lead->status) }}</span><p>{{ $lead->owner?->full_name ?? ($lead->owner_id ? 'Previous owner' : 'Unassigned') }}
                    @if($lead->owner_id && !$lead->hasAvailableOwner())<span class="badge bg-warning text-dark">Unavailable</span>@endif
                    <br>Due: {{ $lead->next_followup_on?->format('d M Y') ?? 'Not scheduled' }}</p></div>
                </div>
                @if($lead->status!=='converted')
                <details class="border border-slate-200 rounded-lg p-3 my-2">
                    <summary class="font-semibold cursor-pointer">Assign, schedule or record follow-up</summary>
                    <form action="{{ route('admission-followups.update',$lead->id) }}" method="POST" class="row g-2 mt-2">@csrf @method('PATCH')
                        <div class="col-md-4"><label class="form-label">Owner<select name="owner_id" class="form-select"><option value="keep" selected>Keep current assignment</option><option value="">Explicitly unassign</option>@foreach($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->full_name }}</option>@endforeach</select></label></div>
                        <div class="col-md-4"><label class="form-label">Next follow-up date<input name="next_followup_on" type="date" value="{{ $lead->next_followup_on?->format('Y-m-d') }}" class="form-control"></label></div>
                        <div class="col-md-4"><label class="form-label">Status<select name="status" class="form-select">@foreach(['open','contacted','waiting','closed'] as $status)<option value="{{ $status }}" @selected($lead->status===$status)>{{ ucfirst($status) }}</option>@endforeach</select></label></div>
                        <div class="col-12"><label class="form-label">Private follow-up note<textarea name="note" class="form-control" rows="2" maxlength="1000"></textarea></label></div>
                        <div class="col-12"><button class="btn btn-primary">Save follow-up</button></div>
                    </form>
                </details>
                @if($lead->status!=='closed')
                <details class="border border-slate-200 rounded-lg p-3 my-2">
                    <summary class="font-semibold cursor-pointer">Link or create application</summary>
                    <p class="text-sm text-slate-600 mt-2">Enter the learner's actual identity; the inquiry sender may be a guardian. Linking does not enroll anyone.</p>
                    <form action="{{ route('admission-followups.convert',$lead->id) }}" method="POST" class="row g-2">@csrf
                        <div class="col-12"><label class="form-label">Existing application (optional)<select name="existing_application_id" class="form-select"><option value="">Create a new application below</option>@foreach($applications as $application)<option value="{{ $application->id }}">#{{ $application->id }} · {{ $application->applicant_name }} · {{ $application->status }}</option>@endforeach</select></label></div>
                        <div class="col-md-6"><label class="form-label">Learner name<input name="applicant_name" class="form-control" maxlength="100"></label></div>
                        <div class="col-md-6"><label class="form-label">Learner login email<input name="applicant_email" type="email" class="form-control" maxlength="150"></label></div>
                        <div class="col-md-6"><label class="form-label">Guardian name<input name="guardian_name" class="form-control" maxlength="100"></label></div>
                        <div class="col-md-6"><label class="form-label">Guardian phone<input name="guardian_phone" class="form-control" maxlength="20"></label></div>
                        <div class="col-md-6"><label class="form-label">Class/program interest<input name="class_interest" class="form-control" maxlength="100"></label></div>
                        <div class="col-12"><button class="btn btn-outline-primary">Link application</button></div>
                    </form>
                </details>
                @endif
                @else
                    <p class="text-sm">Linked application: {{ $lead->application ? '#'.$lead->application->id.' · '.$lead->application->applicant_name : 'No longer available' }}. Use the Admissions desk for review and enrollment.</p>
                @endif
                <details class="text-sm mt-3"><summary class="cursor-pointer">Recent history</summary>
                    @forelse($lead->notes as $note)<div class="border-t border-slate-100 py-2"><strong>{{ str_replace('_',' ',$note->event) }}</strong> · {{ $note->created_at?->format('d M Y H:i') }}<p class="whitespace-pre-wrap">{{ $note->note }}</p></div>@empty<p>No history.</p>@endforelse
                </details>
            </section>
        @empty
            <div class="bg-white p-4 rounded-xl border border-slate-200">No matching enquiries yet.</div>
        @endforelse
        {{ $leads->links() }}
    </div>
</x-app-layout>
