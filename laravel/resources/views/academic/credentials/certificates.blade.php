<x-app-layout title="Certificates & Official Credentials">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Certificates &amp; Credentials</h2>
                <p class="text-sm text-[#667085] mb-0">Issue, print, and revoke official completion, merit, bonafide, graduation, or transfer certificates.</p>
            </div>
            <a href="{{ route('public.certificate.verify') }}" target="_blank" class="btn btn-outline-secondary btn-sm">Public Verification Page</a>
        </div>

        @if($manage)
            <section class="bg-white rounded-xl border border-[#E5E8ED] p-5 space-y-4">
                <h3 class="text-lg font-bold text-[#14243B] mb-0">Issue New Certificate</h3>
                <form method="POST" action="{{ route('credentials.certificates.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @csrf
                    <div>
                        <label for="cert-student" class="form-label small">{{ $labels['learner'] }} *</label>
                        <select id="cert-student" name="student_id" class="form-select" required>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->student_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="cert-type" class="form-label small">Certificate Type *</label>
                        <select id="cert-type" name="certificate_type" class="form-select" required>
                            @foreach(\App\Models\StudentCertificate::TYPES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="cert-program" class="form-label small">{{ $labels['program'] }} (optional)</label>
                        <select id="cert-program" name="program_id" class="form-select">
                            <option value="">Use student default</option>
                            @foreach($programs as $program)
                                <option value="{{ $program->id }}">{{ $program->program_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="cert-title" class="form-label small">Title / Citation *</label>
                        <input id="cert-title" name="title" class="form-control" required maxlength="200" placeholder="e.g. Certificate of Completion in Web Engineering">
                    </div>
                    <div>
                        <label for="cert-date" class="form-label small">Issue Date *</label>
                        <input id="cert-date" type="date" name="issue_date" value="{{ today()->toDateString() }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-3">
                        <label for="cert-desc" class="form-label small">Statement / Remarks (optional)</label>
                        <textarea id="cert-desc" name="description" rows="2" maxlength="2000" class="form-control" placeholder="Optional achievement or conduct note."></textarea>
                    </div>
                    <div class="md:col-span-3 text-end">
                        <button class="btn btn-primary" @disabled($students->isEmpty())>Issue Certificate</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="bg-white rounded-xl border border-[#E5E8ED] p-5">
            <div class="overflow-x-auto">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Number</th><th>{{ $labels['learner'] }}</th><th>Type &amp; Title</th><th>Issued</th><th>Verification Code</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($certificates as $cert)
                            <tr>
                                <td class="font-semibold">{{ $cert->certificate_number }}</td>
                                <td>{{ $cert->student?->full_name }}</td>
                                <td>
                                    <div class="font-semibold">{{ $cert->title }}</div>
                                    <div class="text-xs text-muted">{{ \App\Models\StudentCertificate::TYPES[$cert->certificate_type] ?? $cert->certificate_type }} @if($cert->program) · {{ $cert->program->program_name }} @endif</div>
                                </td>
                                <td>{{ $cert->issue_date?->format('d M Y') }}</td>
                                <td><code>{{ $cert->verification_code }}</code></td>
                                <td>
                                    <span class="badge bg-{{ $cert->status === 'Issued' ? 'success' : 'danger' }}">{{ $cert->status }}</span>
                                </td>
                                <td class="space-y-1">
                                    <a href="{{ route('credentials.certificates.print', $cert->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">Print</a>
                                    @if($manage && $cert->status === 'Issued')
                                        <form method="POST" action="{{ route('credentials.certificates.revoke', $cert->id) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            <input name="revoked_reason" required maxlength="255" placeholder="Reason" class="form-control form-control-sm" style="width:120px;">
                                            <button class="btn btn-sm btn-outline-danger">Revoke</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">No certificates issued yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $certificates->links() }}</div>
        </section>
    </div>
</x-app-layout>
