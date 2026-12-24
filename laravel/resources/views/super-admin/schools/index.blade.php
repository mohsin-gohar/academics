<x-app-layout title="Platform Schools">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">School Management</h2>
                <p class="text-sm text-[#667085] mb-0">Suspend, inspect and restore onboarded schools.</p>
            </div>
            <a href="{{ route('super-admin.dashboard') }}" class="px-4 py-2 rounded-lg text-sm font-semibold border border-[#E5E8ED] bg-white text-[#14243B] hover:bg-gray-50">
                <i class="fas fa-arrow-left me-1.5"></i> Back to Console
            </a>
        </div>

        <form method="GET" action="{{ route('super-admin.schools.index') }}" class="bg-white p-4 rounded-xl shadow-sm border border-[#E5E8ED] flex flex-wrap gap-3 items-center">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search name, code or email"
                   class="flex-1 min-w-[200px] px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm focus:outline-none focus:ring-2 focus:ring-[#168F8A]">
            <select name="status" aria-label="Filter by status" class="px-3 py-2 rounded-lg border border-[#E5E8ED] text-sm bg-white">
                <option value="">All statuses</option>
                @foreach (['active', 'trial', 'suspended', 'disabled'] as $opt)
                    <option value="{{ $opt }}" @selected($status === $opt)>{{ ucfirst($opt) }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#14243B] text-white hover:bg-[#315EAA]">Filter</button>
        </form>

        <div class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F6F7F9] text-xs uppercase text-[#667085]">
                        <tr>
                            <th class="px-6 py-3">School</th>
                            <th class="px-6 py-3">Code</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Active Students</th>
                            <th class="px-6 py-3">Teachers</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E8ED]">
                        @forelse ($schools as $school)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 font-semibold text-[#14243B]">{{ $school->school_name }}</td>
                                <td class="px-6 py-3 text-[#667085]">{{ $school->school_code }}</td>
                                <td class="px-6 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold
                                        {{ $school->status === 'active' ? 'bg-green-100 text-green-700' : '' }}
                                        {{ $school->status === 'trial' ? 'bg-blue-100 text-blue-700' : '' }}
                                        {{ in_array($school->status, ['suspended', 'disabled']) ? 'bg-red-100 text-red-700' : '' }}">
                                        {{ ucfirst($school->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3">{{ number_format($school->active_students_count) }}</td>
                                <td class="px-6 py-3">{{ number_format($school->teachers_count) }}</td>
                                <td class="px-6 py-3 text-right">
                                    <a href="{{ route('super-admin.schools.show', $school->id) }}"
                                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#14243B] text-white hover:bg-[#315EAA]">
                                        Manage
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-[#667085]">No schools match the current filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-[#E5E8ED]">{{ $schools->links() }}</div>
        </div>
    </div>
</x-app-layout>
