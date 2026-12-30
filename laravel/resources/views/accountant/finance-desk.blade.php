@php
    $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school);
    $openInvoices = collect($openInvoices ?? []);
@endphp
<x-app-layout title="Finance Desk">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B] mb-0">Finance Desk</h2>
                <p class="text-sm text-[#667085] mb-0">Record offline payments (Cash, Bank Transfer, Cheque) and monitor outstanding balances.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('accountant.fee-structures.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-layer-group me-1"></i> Fee Structures &amp; Bulk Billing</a>
                <a href="{{ route('accountant.ledger') }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-file-invoice me-1"></i> Ledger &amp; Vouchers</a>
                <a href="{{ route('accountant.fees.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i> Create Invoice</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Outstanding Balance</p>
                <h3 class="text-2xl font-extrabold text-red-600 mb-0">{{ $currency }} {{ number_format($kpi['unpaid'] ?? 0, 2) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Collected</p>
                <h3 class="text-2xl font-extrabold text-[#168F8A] mb-0">{{ $currency }} {{ number_format($kpi['collected'] ?? 0, 2) }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Overdue Invoices</p>
                <h3 class="text-2xl font-extrabold text-amber-600 mb-0">{{ $kpi['overdue'] ?? 0 }}</h3>
            </div>
        </div>

        <section class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
            <h3 class="text-lg font-bold text-[#14243B] mb-4">Record Offline Payment</h3>
            <form method="POST" action="{{ route('accountant.payment.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $submissionKey) }}">
                <div class="md:col-span-2">
                    <label for="invoice" class="form-label small fw-semibold">Invoice *</label>
                    <select id="invoice" name="invoice_id" required class="form-select">
                        @forelse ($openInvoices as $inv)
                            <option value="{{ $inv->id }}" @selected(old('invoice_id') == $inv->id)>{{ $inv->invoice_number }} — {{ $inv->student?->full_name ?? 'Unavailable' }} ({{ $currency }} {{ number_format($inv->balance, 2) }} due)</option>
                        @empty
                            <option value="">No open invoices</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label for="payment-amount" class="form-label small fw-semibold">Amount ({{ $currency }}) *</label>
                    <input type="number" id="payment-amount" name="amount" value="{{ old('amount') }}" step="0.01" min="0.01" class="form-control" required>
                </div>
                <div>
                    <label for="payment-method" class="form-label small fw-semibold">Method (offline) *</label>
                    <select id="payment-method" name="method" class="form-select">
                        <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                        <option value="bank" @selected(old('method') === 'bank')>Bank Transfer</option>
                        <option value="cheque" @selected(old('method') === 'cheque')>Cheque</option>
                    </select>
                </div>
                <div>
                    <label for="payment-date" class="form-label small fw-semibold">Payment date *</label>
                    <input type="date" id="payment-date" name="payment_date" value="{{ old('payment_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="form-control">
                </div>
                <div>
                    <label for="payment-reference" class="form-label small fw-semibold">Reference (optional)</label>
                    <input id="payment-reference" name="reference" value="{{ old('reference') }}" maxlength="100" class="form-control" placeholder="Slip / cheque #">
                </div>
                <div class="md:col-span-3 text-end">
                    <button type="submit" @disabled($openInvoices->isEmpty()) class="btn btn-primary px-4">Record Payment</button>
                </div>
            </form>
        </section>

        <section class="bg-white rounded-xl shadow-sm border border-[#E5E8ED] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E5E8ED] flex justify-between items-center">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Open Invoices</h3>
                <span class="text-xs text-[#667085]">{{ $openInvoices->count() }} open</span>
            </div>
            <div class="overflow-x-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Invoice</th><th>Student</th><th>Net Amount</th><th>Paid</th><th>Balance</th><th>Due</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($openInvoices as $inv)
                            <tr>
                                <td class="small"><strong>{{ $inv->invoice_number }}</strong><br><span class="text-muted">{{ $inv->title }}</span></td>
                                <td>{{ $inv->student?->full_name ?? '—' }}</td>
                                <td>{{ $currency }} {{ number_format($inv->net_amount, 2) }}</td>
                                <td>{{ $currency }} {{ number_format($inv->payments->sum('amount'), 2) }}</td>
                                <td class="fw-bold text-danger">{{ $currency }} {{ number_format($inv->balance, 2) }}</td>
                                <td class="small">{{ $inv->due_date?->format('d M Y') ?? '—' }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('fee-documents.voucher', $inv->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">Voucher</a>
                                    @if($inv->payments->isEmpty())
                                        <form method="POST" action="{{ route('accountant.invoices.cancel', $inv->id) }}" class="d-inline" onsubmit="return confirm('Cancel this unpaid invoice?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No open invoices — everything is settled.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
