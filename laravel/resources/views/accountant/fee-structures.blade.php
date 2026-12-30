<x-app-layout title="Fee Structures & Bulk Billing">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B] mb-0">Fee Structures &amp; Bulk Billing</h2>
                <p class="text-sm text-[#667085] mb-0">Create reusable fee plans and issue invoices in bulk to an entire {{ strtolower($labels['unit']) }}, {{ strtolower($labels['program']) }}, or campus.</p>
            </div>
            <a href="{{ route('accountant.finance-desk') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Back to Finance Desk</a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-4">
                <h3 class="text-lg font-bold text-[#14243B] mb-0">New Fee Structure</h3>
                <form method="POST" action="{{ route('accountant.fee-structures.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="fs-title" class="form-label small fw-semibold">Title *</label>
                        <input id="fs-title" name="title" value="{{ old('title') }}" maxlength="150" class="form-control" required placeholder="e.g. Monthly Tuition Fee">
                    </div>
                    <div>
                        <label for="fs-amount" class="form-label small fw-semibold">Amount ({{ $currency }}) *</label>
                        <input id="fs-amount" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control" required>
                    </div>
                    <div>
                        <label for="fs-freq" class="form-label small fw-semibold">Frequency *</label>
                        <select id="fs-freq" name="frequency" class="form-select" required>
                            @foreach(\App\Models\FeeStructure::FREQUENCIES as $freq)
                                <option value="{{ $freq }}" @selected(old('frequency') === $freq)>{{ ucfirst($freq) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="fs-desc" class="form-label small fw-semibold">Description (optional)</label>
                        <textarea id="fs-desc" name="description" rows="2" maxlength="1000" class="form-control">{{ old('description') }}</textarea>
                    </div>
                    <div class="sm:col-span-2 text-end">
                        <button type="submit" class="btn btn-primary">Save Fee Structure</button>
                    </div>
                </form>
            </section>

            <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-4">
                <h3 class="text-lg font-bold text-[#14243B] mb-0">Generate Bulk Invoices</h3>
                <form method="POST" action="{{ route('accountant.fee-structures.bulk-invoice') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="bi-structure" class="form-label small fw-semibold">Fee Structure *</label>
                        <select id="bi-structure" name="fee_structure_id" class="form-select" required>
                            <option value="">Choose active structure…</option>
                            @foreach($structures->where('is_active', true) as $st)
                                <option value="{{ $st->id }}">{{ $st->title }} — {{ $currency }} {{ number_format($st->amount, 2) }} ({{ ucfirst($st->frequency) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bi-target" class="form-label small fw-semibold">Target Group *</label>
                        <select id="bi-target" name="target_type" class="form-select" required>
                            <option value="all">All Active {{ $labels['learners'] }}</option>
                            <option value="class">Specific {{ $labels['unit'] }}</option>
                            <option value="program">Specific {{ $labels['program'] }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="bi-due" class="form-label small fw-semibold">Due Date *</label>
                        <input id="bi-due" type="date" name="due_date" value="{{ old('due_date', today()->addDays(15)->toDateString()) }}" class="form-control" required>
                    </div>
                    <div>
                        <label for="bi-class" class="form-label small fw-semibold">{{ $labels['unit'] }} (if selected)</label>
                        <select id="bi-class" name="class_id" class="form-select">
                            <option value="">— Optional —</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->class_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bi-program" class="form-label small fw-semibold">{{ $labels['program'] }} (if selected)</label>
                        <select id="bi-program" name="program_id" class="form-select">
                            <option value="">— Optional —</option>
                            @foreach($programs as $program)
                                <option value="{{ $program->id }}">{{ $program->program_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bi-discount" class="form-label small fw-semibold">Discount ({{ $currency }})</label>
                        <input id="bi-discount" type="number" step="0.01" min="0" name="discount_amount" value="{{ old('discount_amount', '0') }}" class="form-control">
                    </div>
                    <div>
                        <label for="bi-inst" class="form-label small fw-semibold">Installments</label>
                        <select id="bi-inst" name="installments_count" class="form-select">
                            @for($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}">{{ $i === 1 ? 'Single payment' : $i.' monthly' }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="bi-title" class="form-label small fw-semibold">Custom Invoice Label (optional)</label>
                        <input id="bi-title" name="invoice_title" maxlength="255" class="form-control" placeholder="Defaults to fee structure title">
                    </div>
                    <div class="sm:col-span-2 text-end">
                        <button type="submit" class="btn btn-primary" @disabled($structures->where('is_active', true)->isEmpty())>Issue Bulk Invoices</button>
                    </div>
                </form>
            </section>
        </div>

        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5">
            <h3 class="text-lg font-bold text-[#14243B] mb-3">Saved Fee Structures</h3>
            <div class="overflow-x-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Title</th><th>Amount</th><th>Frequency</th><th>Invoices Issued</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($structures as $st)
                            <tr>
                                <td class="fw-semibold">{{ $st->title }} @if($st->description)<br><small class="text-muted">{{ $st->description }}</small>@endif</td>
                                <td>{{ $currency }} {{ number_format($st->amount, 2) }}</td>
                                <td>{{ ucfirst($st->frequency) }}</td>
                                <td>{{ $st->invoices_count }}</td>
                                <td><span class="badge bg-{{ $st->is_active ? 'success' : 'secondary' }}">{{ $st->is_active ? 'Active' : 'Archived' }}</span></td>
                                <td>
                                    <form method="POST" action="{{ route('accountant.fee-structures.toggle', $st->id) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary">{{ $st->is_active ? 'Archive' : 'Activate' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No fee structures created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
