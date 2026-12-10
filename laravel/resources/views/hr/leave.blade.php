<x-app-layout title="Leave Management">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Leave Management</h2>
            <p class="text-gray-600">Review leave applications.</p>
        </div>

        <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Pending Leave Requests</h3>
            @if ($leaveRequests ?? [])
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
                            @foreach ($leaveRequests as $lr)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $lr->user->full_name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $lr->leave_type }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $lr->start_date }} to {{ $lr->end_date }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <form method="POST" action="{{ route('hr.leave.decide') }}" class="inline" onsubmit="return confirm('Approve?')">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $lr->id }}">
                                        <input type="hidden" name="decision" value="approve">
                                        <button class="text-xs px-2 py-1 bg-green-50 text-green-600 rounded hover:bg-green-100">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('hr.leave.decide') }}" class="inline" onsubmit="return confirm('Reject?')">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $lr->id }}">
                                        <input type="hidden" name="decision" value="reject">
                                        <button class="text-xs px-2 py-1 bg-red-50 text-red-600 rounded hover:bg-red-100">Reject</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-gray-500">No pending leave requests.</p>
            @endif
        </div>
    </div>
</x-app-layout>
