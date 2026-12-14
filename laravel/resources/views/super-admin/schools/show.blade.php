<x-app-layout title="School: {{ $school->school_name }}">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">{{ $school->school_name }}</h2>
                <p class="text-sm text-[#667085] mb-0">Code {{ $school->school_code }} &middot; {{ $school->school_email }}</p>
            </div>
            <a href="{{ route('super-admin.schools.index') }}" class="px-4 py-2 rounded-lg text-sm font-semibold border border-[#E5E8ED] bg-white text-[#14243B] hover:bg-gray-50">
                <i class="fas fa-arrow-left me-1.5"></i> Back to Schools
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Status</p>
                <h3 class="text-xl font-extrabold mb-0
                    {{ $school->status === 'active' ? 'text-[#168F8A]' : '' }}
                    {{ $school->status === 'trial' ? 'text-[#315EAA]' : '' }}
                    {{ in_array($school->status, ['suspended', 'disabled']) ? 'text-red-600' : '' }}">
                    {{ ucfirst($school->status) }}
                </h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Active Students</p>
                <h3 class="text-xl font-extrabold text-[#14243B] mb-0">{{ number_format($school->active_students_count) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Teachers</p>
                <h3 class="text-xl font-extrabold text-[#14243B] mb-0">{{ number_format($school->teachers_count) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#667085] mb-1">Plan</p>
                <h3 class="text-xl font-extrabold text-[#14243B] mb-0">{{ ucfirst((string) ($school->subscription_plan ?: $school->plan ?: 'none')) }}</h3>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-[#E5E8ED]">
            <h3 class="text-base font-bold text-[#14243B] mb-3">Lifecycle Controls</h3>
            @if (session('success'))
                <div class="mb-3 px-4 py-2 rounded-lg bg-green-50 text-green-700 text-sm">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-3 px-4 py-2 rounded-lg bg-red-50 text-red-700 text-sm">{{ $errors->first() }}</div>
            @endif

            @if ($school->isAccessible())
                <form method="POST" action="{{ route('super-admin.schools.suspend', $school->id) }}"
                      onsubmit="return confirm('Suspend this school? All of its users will be locked out immediately.');">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold bg-red-600 text-white hover:bg-red-700">
                        <i class="fas fa-ban me-1.5"></i> Suspend School
                    </button>
                </form>
            @else
                @if ($school->status !== 'disabled')
                    <form method="POST" action="{{ route('super-admin.schools.reactivate', $school->id) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#168F8A] text-white hover:bg-[#0F7A76]">
                            <i class="fas fa-rotate-right me-1.5"></i> Reactivate School
                        </button>
                    </form>
                @else
                    <p class="text-sm text-[#667085] mb-0">This school is disabled. Restore it through subscription resolution.</p>
                @endif
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E5E8ED]">
                <h3 class="text-base font-bold text-[#14243B] mb-0">School Administrators</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F6F7F9] text-xs uppercase text-[#667085]">
                        <tr>
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Email</th>
                            <th class="px-6 py-3">Role</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E8ED]">
                        @forelse ($admins as $admin)
                            <tr>
                                <td class="px-6 py-3 font-semibold text-[#14243B]">{{ $admin->full_name }}</td>
                                <td class="px-6 py-3 text-[#667085]">{{ $admin->email }}</td>
                                <td class="px-6 py-3">{{ ucfirst($admin->role) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-6 py-8 text-center text-[#667085]">No active administrators on record.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E5E8ED]">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Status History</h3>
            </div>
            <ul class="divide-y divide-[#E5E8ED]">
                @forelse ($history as $entry)
                    <li class="px-6 py-3 text-sm">
                        <span class="font-semibold text-[#14243B]">{{ $entry->action }}</span>
                        <span class="text-[#667085]">&mdash; {{ $entry->description }}</span>
                        <div class="text-xs text-[#667085] mt-1">
                            {{ $entry->created_at->format('Y-m-d H:i') }}
                            @if ($entry->user)
                                by {{ $entry->user->full_name }} ({{ $entry->user->role }})
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-8 text-center text-sm text-[#667085]">No lifecycle events recorded yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
