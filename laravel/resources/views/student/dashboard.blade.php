<x-app-layout title="Student Portal">
    <div class="space-y-6">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Welcome, {{ $u->full_name }}</h2>
                <p class="text-sm text-[#667085] mb-0">{{ optional($st)->student_number ?? 'Scholar' }} &middot; {{ optional($u->school)->school_name }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('credentials.transcript') }}" target="_blank" class="btn btn-sm btn-outline-primary">Transcript / Report Card</a>
                <a href="{{ route('credentials.id-card') }}" target="_blank" class="btn btn-sm btn-outline-secondary">My ID Card</a>
                <a href="{{ route('credentials.certificates.index') }}" class="btn btn-sm btn-outline-secondary">Certificates</a>
            </div>
        </div>

        <x-dashboard-insights :insights="$insights" />

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">My Attendance</p>
                <h3 class="text-3xl font-extrabold text-[#168F8A] mb-0">{{ $attPct }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Course Assessments</p>
                <h3 class="text-3xl font-extrabold text-[#315EAA] mb-0">{{ $record['assessments']->count() }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Open Tasks</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ $pendingTasks }}</h3>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E5E8ED]">
                <h3 class="text-base font-bold text-[#14243B] mb-0">My Tasks (completion only)</h3>
            </div>
            <div class="divide-y divide-[#E5E8ED]">
                @forelse($tasksList as $t)
                <div class="px-6 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-semibold text-[#14243B]">{{ $t->title }}</div><div class="text-sm">{{ $t->description }}</div>
                        <div class="text-xs text-[#667085]">Due: {{ optional($t->due_date)->format('M d, Y') ?? $t->due_date ?? '—' }} &middot; Priority: {{ $t->priority }}</div>
                    </div>
                    @if(in_array($t->status, ['Pending','In Progress'], true))
                        <form method="POST" action="{{ route('student.tasks.complete', $t->id) }}">@csrf<button class="btn btn-outline-primary">Mark complete</button></form>
                    @endif
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $t->status === 'Completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $t->status }}</span>
                </div>
                @empty
                <div class="px-6 py-6 text-sm text-[#667085] text-center">No tasks assigned yet.</div>
                @endforelse
            </div>
            {{ $tasksList->links() }}
        </div>
        @include('academic.partials.student-record', ['record' => $record])
    </div>
</x-app-layout>
