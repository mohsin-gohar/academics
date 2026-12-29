@php
    $sid = Auth::user()->school_id;
    $school = Auth::user()->school;
    $studentCount = \App\Models\Student::where('school_id', $sid)->where('status', 'Active')->count();
    $teacherCount = \App\Models\User::where('school_id', $sid)->where('role', 'teacher')->where('is_active', 1)->count();
    $staffCount = \App\Models\User::where('school_id', $sid)->whereNotIn('role', ['student', 'parent', 'super_admin'])->where('is_active', 1)->count();
    $attTotal = \App\Models\Attendance::where('school_id', $sid)->whereDate('attendance_date', now()->toDateString())->count();
    $attPresent = \App\Models\Attendance::where('school_id', $sid)->whereDate('attendance_date', now()->toDateString())->whereIn('status', ['present', 'late'])->count();
    $attRate = $attTotal > 0 ? round(($attPresent / $attTotal) * 100) . '%' : '—';
    $recentStudents = \App\Models\Student::where('school_id', $sid)->latest('id')->limit(6)->get();
    $upcomingEvents = \App\Models\SchoolEvent::where('school_id', $sid)->whereDate('event_date', '>=', now()->toDateString())->where('status','!=','Cancelled')->orderBy('event_date')->limit(5)->get();
@endphp
<x-app-layout title="School Dashboard">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">{{ $school->school_name ?? 'School Dashboard' }}</h2>
                <p class="text-sm text-[#667085] mb-0">
                    Code: <strong>{{ $school->school_code ?? '—' }}</strong> &middot; {{ ucfirst($school->plan ?? 'basic') }} Plan
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('student.students.create') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold bg-[#14243B] text-white hover:bg-[#315EAA]">
                    <i class="fas fa-user-plus me-1"></i> Add Student
                </a>
                <a href="{{ route('accountant.finance-desk') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-[#E5E8ED] bg-white text-[#14243B] hover:bg-gray-50">
                    <i class="fas fa-file-invoice-dollar me-1 text-[#168F8A]"></i> Finance Desk
                </a>
                <a href="{{ route('school-admin.announcements') }}" class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-[#E5E8ED] bg-white text-[#14243B] hover:bg-gray-50">
                    <i class="fas fa-bullhorn me-1 text-[#315EAA]"></i> Announcements
                </a>
            </div>
        </div>

        <x-dashboard-insights :insights="$insights" />

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Active Students</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ number_format($studentCount) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Faculty Teachers</p>
                <h3 class="text-3xl font-extrabold text-[#315EAA] mb-0">{{ number_format($teacherCount) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Total Staff</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ number_format($staffCount) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Today's Attendance</p>
                <h3 class="text-3xl font-extrabold text-[#168F8A] mb-0">{{ $attRate }}</h3>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E5E8ED] flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#14243B] mb-0">Enrolled Students</h3>
                    <a href="{{ route('student.students.index') }}" class="text-xs font-semibold text-[#315EAA] hover:underline">View All &rarr;</a>
                </div>
                <div class="divide-y divide-[#E5E8ED]">
                    @forelse($recentStudents as $st)
                    <div class="px-5 py-3 flex items-center justify-between text-sm">
                        <div>
                            <div class="font-semibold text-[#14243B]">{{ $st->full_name }}</div>
                            <div class="text-xs text-[#667085]">{{ $st->student_number }} &middot; {{ $st->email }}</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">{{ $st->status }}</span>
                    </div>
                    @empty
                    <div class="px-5 py-6 text-sm text-[#667085] text-center">No students enrolled yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E5E8ED] flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#14243B] mb-0">Upcoming Campus Events</h3>
                    @if($school)
                    <a href="{{ route('public.events', ['code' => $school->school_code]) }}" target="_blank" class="text-xs font-semibold text-[#315EAA] hover:underline">Calendar &rarr;</a>
                    @endif
                </div>
                <div class="divide-y divide-[#E5E8ED]">
                    @forelse($upcomingEvents as $ev)
                    <div class="px-5 py-3 flex items-center justify-between text-sm">
                        <div>
                            <div class="font-semibold text-[#14243B]">{{ $ev->title }}</div>
                            <div class="text-xs text-[#667085]">{{ $ev->event_type }}</div>
                        </div>
                        <span class="text-xs font-semibold text-[#315EAA]">{{ optional($ev->event_date)->format('M d, Y') ?? $ev->event_date }}</span>
                    </div>
                    @empty
                    <div class="px-5 py-6 text-sm text-[#667085] text-center">No upcoming events scheduled.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
