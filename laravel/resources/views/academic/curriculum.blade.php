<x-app-layout title="Course progress">
    <div class="space-y-5">
        <div><h2 class="text-2xl font-bold">Course curriculum &amp; progress</h2><p class="text-sm text-slate-600">Progress is based on topics explicitly recorded as delivered, not elapsed time or grades.</p></div>
        @if(auth()->user()->role==='parent')<form method="GET" action="{{ route('curriculum.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 flex flex-wrap gap-3 items-end"><div><label for="curr-child" class="form-label">Linked child</label><select id="curr-child" name="student" class="form-select">@foreach($children as $child)<option value="{{ $child->id }}" @selected($selectedChild?->id===$child->id)>{{ $child->full_name }}</option>@endforeach</select></div><button class="btn btn-outline-secondary">Select child</button></form>@endif
        <form method="GET" action="{{ route('curriculum.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 flex flex-wrap gap-3 items-end">
            @if(auth()->user()->role==='parent' && $selectedChild)<input type="hidden" name="student" value="{{ $selectedChild->id }}">@endif
            <div><label for="curr-course" class="form-label">Active course</label><select id="curr-course" name="course" class="form-select"><option value="">Choose course</option>@foreach($courses as $entry)<option value="{{ $entry->id }}" @selected($course?->id===$entry->id)>{{ $entry->course_name }} · {{ $entry->course_code }}</option>@endforeach</select></div>
            <button class="btn btn-outline-primary">View course</button>
        </form>
        @if($course)
        <section class="bg-white p-5 rounded-xl border border-slate-200">
            <h3 class="text-lg font-bold">{{ $course->course_name }}</h3>
            @if($percent!==null)
            <div class="flex justify-between gap-2 text-sm"><span>{{ $completed }} of {{ $topics->count() }} planned topics delivered</span><strong>{{ $percent }}%</strong></div>
            <progress class="w-full mt-2" max="100" value="{{ $percent }}" aria-label="Delivered curriculum">{{ $percent }}%</progress>
            @else<p>No curriculum has been defined yet.</p>@endif
        </section>
        @if($manage)
        <details class="bg-white p-4 rounded-xl border border-slate-200">
            <summary class="font-semibold cursor-pointer">Add planned topic</summary>
            <form method="POST" action="{{ route('curriculum.add',$course->id) }}" class="space-y-3 mt-3">@csrf
                <label class="form-label">Topic title<input name="title" maxlength="150" required class="form-control"></label>
                <label class="form-label">Learning objectives<textarea name="objectives" maxlength="2000" rows="3" class="form-control"></textarea></label>
                <button class="btn btn-primary">Add topic</button>
            </form>
        </details>
        @endif
        @foreach($topics as $topic)
            <section class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="flex flex-wrap justify-between gap-3"><h3 class="font-bold">{{ $topic->position }}. {{ $topic->title }}</h3><span class="badge text-bg-light">{{ ucfirst($topic->status) }}</span></div>
                <p class="whitespace-pre-wrap text-sm text-slate-600">{{ $topic->objectives }}</p>
                @if($topic->delivery)
                    <p class="text-sm text-teal-700">Delivered {{ $topic->delivery->delivered_on?->format('d M Y') }}</p>
                    @if($manage && $topic->delivery->staff_summary)<p class="text-sm whitespace-pre-wrap">Staff session note: {{ $topic->delivery->staff_summary }}</p>@endif
                @elseif($manage && $topic->status==='planned')
                    <details class="mt-3"><summary class="text-sm font-semibold cursor-pointer">Log session completion</summary>
                    <form method="POST" action="{{ route('curriculum.deliver',[$course->id,$topic->id]) }}" class="row g-2 mt-1">@csrf
                        <div class="col-md-4"><label class="form-label">Delivered on<input type="date" name="delivered_on" required max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="form-control"></label></div>
                        <div class="col-md-8"><label class="form-label">Private staff summary<textarea name="staff_summary" rows="2" maxlength="1500" class="form-control"></textarea></label></div>
                        <div class="col-12"><button class="btn btn-primary">Record actual delivery</button></div>
                    </form></details>
                    <form method="POST" action="{{ route('curriculum.archive',[$course->id,$topic->id]) }}" class="mt-2">@csrf<button class="btn btn-sm btn-outline-secondary">Archive unused topic</button></form>
                @endif
            </section>
        @endforeach
        <section class="bg-white p-4 rounded-xl border border-slate-200">
            <h3 class="font-bold">Study resources &amp; project guides</h3>
            <p class="text-sm text-slate-600">Course-scoped exam preparation and project notes. Text-only resources.</p>
            @if($manage)
                <details class="mb-3"><summary class="cursor-pointer font-semibold">Publish learning resource</summary>
                    <form method="POST" action="{{ route('curriculum.resource',$course->id) }}" class="space-y-3 mt-3">@csrf
                        <label class="form-label">Title<input name="title" required maxlength="150" class="form-control"></label>
                        <label class="form-label">Type<select name="kind" class="form-select"><option value="exam_prep">Exam prep</option><option value="project_guide">Project guide</option><option value="reference">Reference</option></select></label>
                        <label class="form-label block">Resource text<textarea name="content" required maxlength="8000" rows="5" class="form-control"></textarea></label>
                        <button class="btn btn-primary">Publish resource</button>
                    </form>
                </details>
            @endif
            @forelse($resources as $resource)
                <div class="border-t py-3"><h4 class="font-semibold">{{ $resource->title }} · {{ str_replace('_',' ',$resource->kind) }}</h4><p class="whitespace-pre-wrap break-words">{{ $resource->content }}</p>
                @if($manage)<form method="POST" action="{{ route('curriculum.resource.archive',[$course->id,$resource->id]) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Archive resource</button></form>@endif</div>
            @empty<p>No published resources yet.</p>@endforelse
        </section>
        @else<div class="bg-white p-5 rounded-xl border border-slate-200">No accessible active courses yet.</div>@endif
    </div>
</x-app-layout>
