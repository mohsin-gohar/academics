<x-app-layout title="Principal Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Principal Dashboard</h2>
            <p class="text-gray-600">Academic oversight, approvals and school performance.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            @foreach ($stats ?? [] as $card)
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-{{ $card['color'] }}-100 text-{{ $card['color'] }}-600">
                        <i class="fas {{ $card['icon'] }}"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
                        <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $card['value'] }}</h3>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Pending Leave Requests</h3>
                @if ($pendingLeave ?? [])
                    <div class="space-y-3">
                        @foreach ($pendingLeave as $lr)
                        <div class="flex items-center justify-between py-2 border-b border-gray-50">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $lr['full_name'] }}</p>
                                <p class="text-xs text-gray-500">{{ $lr['leave_type'] }} &bull; {{ $lr['dates'] }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="inline" onsubmit="return confirm('Approve this leave?')">
                                    @csrf
                                    <input type="hidden" name="action" value="leave_decide">
                                    <input type="hidden" name="id" value="{{ $lr['id'] }}">
                                    <input type="hidden" name="decision" value="approve">
                                    <button class="text-xs px-2 py-1 bg-green-50 text-green-600 rounded hover:bg-green-100">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="inline" onsubmit="return confirm('Reject this leave?')">
                                    @csrf
                                    <input type="hidden" name="action" value="leave_decide">
                                    <input type="hidden" name="id" value="{{ $lr['id'] }}">
                                    <input type="hidden" name="decision" value="reject">
                                    <button class="text-xs px-2 py-1 bg-red-50 text-red-600 rounded hover:bg-red-100">Reject</button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">No pending leave requests.</p>
                @endif
            </div>

            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Pending Expense Approvals</h3>
                @if ($pendingExpenses ?? [])
                    <div class="space-y-3">
                        @foreach ($pendingExpenses as $ex)
                        <div class="flex items-center justify-between py-2 border-b border-gray-50">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $ex['title'] }}</p>
                                <p class="text-xs text-gray-500">{{ $ex['created'] }} &bull; ${{ number_format($ex['amount'], 2) }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="inline" onsubmit="return confirm('Approve this expense?')">
                                    @csrf
                                    <input type="hidden" name="action" value="expense_decide">
                                    <input type="hidden" name="id" value="{{ $ex['id'] }}">
                                    <input type="hidden" name="decision" value="approve">
                                    <button class="text-xs px-2 py-1 bg-green-50 text-green-600 rounded hover:bg-green-100">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="inline" onsubmit="return confirm('Reject this expense?')">
                                    @csrf
                                    <input type="hidden" name="action" value="expense_decide">
                                    <input type="hidden" name="id" value="{{ $ex['id'] }}">
                                    <input type="hidden" name="decision" value="reject">
                                    <button class="text-xs px-2 py-1 bg-red-50 text-red-600 rounded hover:bg-red-100">Reject</button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">No pending expense approvals.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
