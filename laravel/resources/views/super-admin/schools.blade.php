<x-app-layout title="Institution Management">
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-extrabold text-[#14243B] mb-1">Institution &amp; Branch Onboarding</h2>
            <p class="text-sm text-[#667085] mb-0">Create isolated schools, colleges, universities, or training centers with a 30-day trial. No payment, email, or automatic sign-in is performed.</p>
        </div>

        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5">
            <h3 class="text-base font-bold text-[#14243B] mb-4">Onboard New Institution</h3>
            <form method="POST" action="{{ route('super-admin.schools.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label for="school-name" class="form-label small fw-semibold">Institution name *</label>
                    <input id="school-name" name="school_name" value="{{ old('school_name') }}" maxlength="150" required class="form-control">
                </div>
                <div>
                    <label for="school-code" class="form-label small fw-semibold">Unique code *</label>
                    <input id="school-code" name="school_code" value="{{ old('school_code') }}" maxlength="20" required class="form-control uppercase">
                </div>
                <div>
                    <label for="institution-type" class="form-label small fw-semibold">Institution type</label>
                    <select id="institution-type" name="institution_type" class="form-select">
                        @foreach(\App\Services\InstitutionProfile::TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('institution_type', 'school') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="currency-code" class="form-label small fw-semibold">Currency</label>
                    <select id="currency-code" name="currency_code" class="form-select">
                        @foreach(\App\Services\InstitutionProfile::CURRENCIES as $code)
                            <option value="{{ $code }}" @selected(old('currency_code', 'PKR') === $code)>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="school-email" class="form-label small fw-semibold">Official email *</label>
                    <input id="school-email" type="email" name="school_email" value="{{ old('school_email') }}" maxlength="150" required class="form-control">
                </div>
                <div>
                    <label for="school-phone" class="form-label small fw-semibold">Phone</label>
                    <input id="school-phone" name="school_phone" value="{{ old('school_phone') }}" maxlength="20" class="form-control">
                </div>
                <div class="md:col-span-2">
                    <label for="school-address" class="form-label small fw-semibold">Campus address</label>
                    <input id="school-address" name="school_address" value="{{ old('school_address') }}" maxlength="500" class="form-control">
                </div>
                <div>
                    <label for="group-id" class="form-label small fw-semibold">Campus group (optional)</label>
                    <select id="group-id" name="group_id" class="form-select">
                        <option value="">Independent institution</option>
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}" @selected(old('group_id') == $group->id)>{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="owner-name" class="form-label small fw-semibold">Owner / administrator name *</label>
                    <input id="owner-name" name="owner_name" value="{{ old('owner_name') }}" maxlength="100" required class="form-control">
                </div>
                <div class="md:col-span-2">
                    <label for="admin-email" class="form-label small fw-semibold">Administrator's verified email *</label>
                    <input id="admin-email" type="email" name="admin_email" value="{{ old('admin_email') }}" maxlength="150" required class="form-control">
                </div>
                <div class="md:col-span-3 text-end">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Create Institution &amp; Administrator</button>
                </div>
            </form>
        </section>

        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E5E8ED] flex justify-between items-center">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Registered Institutions</h3>
                <span class="text-xs text-[#667085]">{{ $schools->total() }} total</span>
            </div>
            <div class="overflow-x-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Institution</th><th>Type &amp; Currency</th><th>Status</th><th>Accounts</th><th>Trial ends</th><th>Access control</th></tr>
                    </thead>
                    <tbody>
                        @forelse($schools as $school)
                            @php
                                $badge = match ($school->status) {
                                    'active' => 'success',
                                    'trial' => 'primary',
                                    default => 'danger',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $school->school_name }}</div>
                                    <div class="small text-muted">{{ $school->school_code }}</div>
                                </td>
                                <td class="small">{{ \App\Services\InstitutionProfile::typeLabel($school) }} · {{ \App\Services\InstitutionProfile::currency($school) }}</td>
                                <td><span class="badge bg-{{ $badge }}">{{ ucfirst($school->status) }}</span></td>
                                <td>{{ $school->users_count }}</td>
                                <td class="small">{{ $school->trial_ends_at?->format('Y-m-d') ?? '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('super-admin.schools.access', $school->id) }}" class="d-flex gap-2 align-items-center">
                                        @csrf
                                        <select id="status-{{ $school->id }}" name="status" class="form-select form-select-sm" style="width:auto;" aria-label="Access status">
                                            @foreach(['active','trial','suspended','disabled'] as $status)
                                                <option @selected($status === $school->status)>{{ $status }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Update</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No institutions registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-[#E5E8ED]">{{ $schools->links() }}</div>
        </section>
    </div>
</x-app-layout>
