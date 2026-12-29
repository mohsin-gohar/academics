<x-app-layout title="Principal Workspace">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Principal Workspace</h2>
            <p class="text-gray-600">Oversight, approvals and academic monitoring.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-amber-100 text-amber-600"><i class="fas fa-calendar-xmark"></i></div>
                    <div>
                        <p class="text-sm text-gray-500">Pending Leave</p>
                        <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['pendingLeave'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-red-100 text-red-600"><i class="fas fa-money-bill-wave"></i></div>
                    <div>
                        <p class="text-sm text-gray-500">Pending Expenses</p>
                        <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['pendingExpenses'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600"><i class="fas fa-chalkboard-teacher"></i></div>
                    <div>
                        <p class="text-sm text-gray-500">Teachers</p>
                        <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['teachers'] }}</h3>
                    </div>
                </div>
            </div>
        </div>

        @if ($stats['pendingLeave'])
        <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Pending Leave Requests</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Applicant</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Dates</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">Decision</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($pendingLeave ?? [] as $lr)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $lr->user?->full_name ?? 'Unavailable' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $lr['leave_type'] }}<div class="text-xs whitespace-normal">{{ $lr->reason }}</div></td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $lr->start_date->format('Y-m-d') }} to {{ $lr->end_date->format('Y-m-d') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($lr->user_id !== auth()->id() && $lr->submitted_by !== auth()->id())
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="inline" onsubmit="return confirm('Approve?')">
                                    @csrf
                                    <input type="hidden" name="action" value="leave_decide">
                                    <input type="hidden" name="id" value="{{ $lr['id'] }}">
                                    <input type="hidden" name="decision" value="approve">
                                    <button class="text-xs px-2 py-1 bg-green-50 text-green-600 rounded hover:bg-green-100">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="inline" onsubmit="return confirm('Reject?')">
                                    @csrf
                                    <input type="hidden" name="action" value="leave_decide">
                                    <input type="hidden" name="id" value="{{ $lr['id'] }}">
                                    <input type="hidden" name="decision" value="reject">
                                    <button class="text-xs px-2 py-1 bg-red-50 text-red-600 rounded hover:bg-red-100">Reject</button>
                                </form>
                                @else — @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</x-app-layout>
