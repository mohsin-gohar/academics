@php
    $u = Auth::user();
    $st = \App\Models\Student::where('school_id', $u->school_id)->where('user_id', $u->id)->first();
    $attTotal = $st ? \App\Models\Attendance::where('school_id', $u->school_id)->where('student_id', $st->id)->count() : 0;
    $attPres = $st ? \App\Models\Attendance::where('school_id', $u->school_id)->where('student_id', $st->id)->whereIn('status', ['present', 'late'])->count() : 0;
    $attPct = $attTotal > 0 ? round(($attPres / $attTotal) * 100) . '%' : '—';
    $avgMark = $st ? \App\Models\StudentMark::where('school_id', $u->school_id)->where('student_id', $st->id)->avg('marks_obtained') : null;
    $pendingTasks = \App\Models\Task::where('school_id', $u->school_id)
        ->where(function($q) use ($u, $st) {
            $q->where('user_id', $u->id);
            if ($st) $q->orWhere('student_id', $st->id);
        })
        ->where('status', '!=', 'Completed')
        ->count();
    $tasksList = \App\Models\Task::where('school_id', $u->school_id)
        ->where(function($q) use ($u, $st) {
            $q->where('user_id', $u->id);
            if ($st) $q->orWhere('student_id', $st->id);
        })
        ->latest('id')->limit(6)->get();
@endphp
<x-app-layout title="Student Portal">
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-extrabold text-[#14243B]">Welcome, {{ $u->full_name }}</h2>
            <p class="text-sm text-[#667085] mb-0">{{ optional($st)->student_number ?? 'Scholar' }} &middot; {{ optional($u->school)->school_name }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">My Attendance</p>
                <h3 class="text-3xl font-extrabold text-[#168F8A] mb-0">{{ $attPct }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Average Score</p>
                <h3 class="text-3xl font-extrabold text-[#315EAA] mb-0">{{ $avgMark ? round($avgMark, 1) . '%' : '—' }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Open Assignments</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ $pendingTasks }}</h3>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E5E8ED]">
                <h3 class="text-base font-bold text-[#14243B] mb-0">My Tasks & Assignments</h3>
            </div>
            <div class="divide-y divide-[#E5E8ED]">
                @forelse($tasksList as $t)
                <div class="px-6 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-semibold text-[#14243B]">{{ $t->title }}</div>
                        <div class="text-xs text-[#667085]">Due: {{ optional($t->due_date)->format('M d, Y') ?? $t->due_date ?? '—' }} &middot; Priority: {{ $t->priority }}</div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $t->status === 'Completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $t->status }}</span>
                </div>
                @empty
                <div class="px-6 py-6 text-sm text-[#667085] text-center">No assignments assigned yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
