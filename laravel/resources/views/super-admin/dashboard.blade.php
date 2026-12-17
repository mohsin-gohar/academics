@php
    $schoolsList = \App\Models\School::withCount([
        'students as active_students_count' => fn($q) => $q->where('status', 'Active'),
        'users as teachers_count' => fn($q) => $q->where('role', 'teacher')->where('is_active', 1),
    ])->orderBy('school_name')->get();
    $totalSchools = $schoolsList->count();
    $activeSchools = $schoolsList->where('is_active', true)->where('status', '!=', 'suspended')->count();
    $totalStudents = \App\Models\Student::where('status', 'Active')->count();
    $activeSubs = \Illuminate\Support\Facades\Schema::hasTable('school_subscriptions')
        ? \App\Models\SchoolSubscription::where('status', 'active')->count()
        : $activeSchools;
@endphp
<x-app-layout title="Platform Overview">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Platform Super Admin Console</h2>
                <p class="text-sm text-[#667085] mb-0">Multi-tenant SaaS overview across all onboarded schools.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('super-admin.schools.index') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#168F8A] text-white hover:bg-[#0F7A76]">
                    <i class="fas fa-school me-1.5"></i> Manage Schools
                </a>
                <a href="{{ route('schools.directory') }}" target="_blank" class="px-4 py-2 rounded-lg text-sm font-semibold border border-[#E5E8ED] bg-white text-[#14243B] hover:bg-gray-50">
                    <i class="fas fa-globe me-1.5 text-[#168F8A]"></i> View Public Directory
                </a>
                <a href="{{ route('register') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#14243B] text-white hover:bg-[#315EAA]">
                    <i class="fas fa-plus me-1.5"></i> Onboard School
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Total Schools</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ number_format($totalSchools) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Active Schools</p>
                <h3 class="text-3xl font-extrabold text-[#168F8A] mb-0">{{ number_format($activeSchools) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Active Students</p>
                <h3 class="text-3xl font-extrabold text-[#315EAA] mb-0">{{ number_format($totalStudents) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Active Subscriptions</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ number_format($activeSubs) }}</h3>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E5E8ED] flex items-center justify-between">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Registered Schools</h3>
                <span class="text-xs font-semibold text-[#667085]">{{ $totalSchools }} institutions</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F6F7F9] text-xs uppercase text-[#667085]">
                        <tr>
                            <th class="px-6 py-3">School</th>
                            <th class="px-6 py-3">Code</th>
                            <th class="px-6 py-3">Plan</th>
                            <th class="px-6 py-3">Students</th>
                            <th class="px-6 py-3">Teachers</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Public Portal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E8ED]">
                        @forelse($schoolsList as $sch)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-3.5">
                                <div class="font-semibold text-[#14243B]">{{ $sch->school_name }}</div>
                                <div class="text-xs text-[#667085]">{{ $sch->school_address ?: $sch->school_email }}</div>
                            </td>
                            <td class="px-6 py-3.5 font-mono text-xs font-semibold">{{ $sch->school_code }}</td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#D6E4F0] text-[#14243B]">
                                    {{ ucfirst($sch->plan ?? 'basic') }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 font-semibold">{{ $sch->active_students_count }}</td>
                            <td class="px-6 py-3.5 font-semibold">{{ $sch->teachers_count }}</td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                    {{ ucfirst($sch->status ?? 'active') }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <a href="{{ route('school.portal', $sch->school_code) }}" target="_blank" class="text-[#315EAA] font-semibold hover:underline">
                                    Visit Portal &rarr;
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-6 py-8 text-center text-[#667085]">No schools registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
