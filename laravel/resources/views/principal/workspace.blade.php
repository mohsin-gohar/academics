@php $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school); @endphp
<x-app-layout title="Approvals Workspace">
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-extrabold text-[#14243B] mb-0">Approvals Workspace</h2>
            <p class="text-sm text-[#667085] mb-0">Review pending leave requests, campus expenses, and faculty roster.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Pending Leave</p>
                <h3 class="text-2xl font-extrabold text-amber-600 mb-0">{{ $stats['pendingLeave'] }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Pending Expenses</p>
                <h3 class="text-2xl font-extrabold text-red-600 mb-0">{{ $stats['pendingExpenses'] }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Active Educators</p>
                <h3 class="text-2xl font-extrabold text-[#315EAA] mb-0">{{ $stats['teachers'] }}</h3>
            </div>
        </div>

        <section class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] p-5">
            <h3 class="text-base font-bold text-[#14243B] mb-3">Pending Leave Requests</h3>
            <div class="overflow-x-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Applicant</th><th>Type &amp; Reason</th><th>Dates</th><th class="text-end">Decision</th></tr></thead>
                    <tbody>
                        @forelse ($pendingLeave ?? [] as $lr)
                        <tr>
                            <td class="fw-semibold">{{ $lr->user?->full_name ?? 'Unavailable' }}</td>
                            <td>{{ $lr->leave_type }}<div class="small text-muted">{{ $lr->reason }}</div></td>
                            <td class="small text-nowrap">{{ $lr->start_date?->format('Y-m-d') }} to {{ $lr->end_date?->format('Y-m-d') }}</td>
                            <td class="text-end text-nowrap">
                                @if($lr->user_id !== auth()->id() && $lr->submitted_by !== auth()->id())
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="d-inline" onsubmit="return confirm('Approve this leave request?')">
                                    @csrf<input type="hidden" name="action" value="leave_decide"><input type="hidden" name="id" value="{{ $lr->id }}"><input type="hidden" name="decision" value="approve">
                                    <button class="btn btn-sm btn-outline-success">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="d-inline" onsubmit="return confirm('Reject this leave request?')">
                                    @csrf<input type="hidden" name="action" value="leave_decide"><input type="hidden" name="id" value="{{ $lr->id }}"><input type="hidden" name="decision" value="reject">
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                                @else — @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No pending leave requests.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] p-5">
            <h3 class="text-base font-bold text-[#14243B] mb-3">Pending Expense Approvals</h3>
            <div class="overflow-x-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Title</th><th>Submitted By</th><th>Date</th><th>Amount ({{ $currency }})</th><th class="text-end">Decision</th></tr></thead>
                    <tbody>
                        @forelse ($pendingExpenses ?? [] as $ex)
                        <tr>
                            <td class="fw-semibold">{{ $ex->title }}@if($ex->category)<br><small class="text-muted">{{ $ex->category }}</small>@endif</td>
                            <td>{{ $ex->createdBy?->full_name ?? '—' }}</td>
                            <td class="small">{{ $ex->expense_date?->format('Y-m-d') }}</td>
                            <td class="fw-semibold">{{ number_format($ex->amount, 2) }}</td>
                            <td class="text-end text-nowrap">
                                @can('expenses.approve')
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="d-inline" onsubmit="return confirm('Approve this expense?')">
                                    @csrf<input type="hidden" name="action" value="expense_decide"><input type="hidden" name="id" value="{{ $ex->id }}"><input type="hidden" name="decision" value="approve">
                                    <button class="btn btn-sm btn-outline-success">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('principal.workspace.decide') }}" class="d-inline" onsubmit="return confirm('Reject this expense?')">
                                    @csrf<input type="hidden" name="action" value="expense_decide"><input type="hidden" name="id" value="{{ $ex->id }}"><input type="hidden" name="decision" value="reject">
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                                @else — @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No pending expenses awaiting decision.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] p-5">
            <h3 class="text-base font-bold text-[#14243B] mb-3">Faculty Roster</h3>
            <div class="overflow-x-auto">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($teacherRows ?? [] as $tr)
                        <tr>
                            <td class="fw-semibold">{{ $tr->full_name }}</td>
                            <td class="small text-muted">{{ $tr->email }}</td>
                            <td><span class="badge bg-{{ $tr->is_active ? 'success' : 'secondary' }}">{{ $tr->is_active ? 'Active' : 'Inactive' }}</span></td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No faculty accounts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
