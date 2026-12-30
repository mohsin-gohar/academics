<x-app-layout :title="$labels['terms'].' & '.$labels['programs']">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">{{ $labels['terms'] }}, {{ $labels['programs'] }} &amp; Grading Scale</h2>
                <p class="text-sm text-[#667085] mb-0">Configured for <strong>{{ \App\Services\InstitutionProfile::typeLabel($school) }}</strong> mode ({{ \App\Services\InstitutionProfile::GRADING_MODES[$school->grading_mode ?? 'percentage'] ?? 'Percentage' }}).</p>
            </div>
            <a href="{{ route('school-admin.settings.index') }}" class="btn btn-outline-secondary btn-sm">Institution Settings</a>
        </div>

        <section class="bg-white rounded-xl border border-[#E5E8ED] p-5 space-y-4">
            <h3 class="text-lg font-bold text-[#14243B] mb-0">{{ $labels['terms'] }}</h3>
            <form method="POST" action="{{ route('academic.structure.terms.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                @csrf
                <div class="md:col-span-2">
                    <label for="term-name" class="form-label small">Name *</label>
                    <input id="term-name" name="name" class="form-control" required placeholder="e.g. Fall 2026 / Term 1">
                </div>
                <div>
                    <label for="term-code" class="form-label small">Code *</label>
                    <input id="term-code" name="code" class="form-control uppercase" required placeholder="FALL-26">
                </div>
                <div>
                    <label for="term-type" class="form-label small">Type</label>
                    <select id="term-type" name="term_type" class="form-select">
                        @foreach(\App\Models\AcademicTerm::TYPES as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="term-start" class="form-label small">Start *</label>
                    <input id="term-start" type="date" name="start_date" class="form-control" required>
                </div>
                <div>
                    <label for="term-end" class="form-label small">End *</label>
                    <input id="term-end" type="date" name="end_date" class="form-control" required>
                </div>
                <div class="md:col-span-6 flex flex-wrap items-center justify-between gap-2">
                    <label class="text-sm"><input type="checkbox" name="is_current" value="1"> Mark as current {{ strtolower($labels['term']) }}</label>
                    <button class="btn btn-primary btn-sm">Add {{ $labels['term'] }}</button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Name</th><th>Code</th><th>Type</th><th>Dates</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse($terms as $term)
                            <tr>
                                <td class="font-semibold">{{ $term->name }} @if($term->is_current)<span class="badge bg-success ms-1">Current</span>@endif</td>
                                <td>{{ $term->code }}</td>
                                <td>{{ ucfirst($term->term_type) }}</td>
                                <td>{{ $term->start_date?->format('d M Y') }} – {{ $term->end_date?->format('d M Y') }}</td>
                                <td>{{ $term->status }}</td>
                                <td class="flex flex-wrap gap-1">
                                    @if(! $term->is_current && $term->status !== 'Closed')
                                        <form method="POST" action="{{ route('academic.structure.terms.current', $term->id) }}">@csrf<button class="btn btn-outline-primary btn-sm">Set Current</button></form>
                                    @endif
                                    @if($term->status !== 'Closed')
                                        <form method="POST" action="{{ route('academic.structure.terms.status', $term->id) }}">@csrf<input type="hidden" name="status" value="Closed"><button class="btn btn-outline-secondary btn-sm">Close</button></form>
                                    @else
                                        <form method="POST" action="{{ route('academic.structure.terms.status', $term->id) }}">@csrf<input type="hidden" name="status" value="Active"><button class="btn btn-outline-success btn-sm">Reopen</button></form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No {{ strtolower($labels['terms']) }} added yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-xl border border-[#E5E8ED] p-5 space-y-4">
            <h3 class="text-lg font-bold text-[#14243B] mb-0">{{ $labels['programs'] }}</h3>
            <form method="POST" action="{{ route('academic.structure.programs.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                @csrf
                <div>
                    <label for="prog-code" class="form-label small">Code *</label>
                    <input id="prog-code" name="program_code" class="form-control uppercase" required placeholder="BS-CS">
                </div>
                <div class="md:col-span-2">
                    <label for="prog-name" class="form-label small">Name *</label>
                    <input id="prog-name" name="program_name" class="form-control" required placeholder="e.g. BS Computer Science / Science Stream">
                </div>
                <div>
                    <label for="prog-level" class="form-label small">Level</label>
                    <select id="prog-level" name="level" class="form-select">
                        @foreach(\App\Models\AcademicProgram::LEVELS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prog-dept" class="form-label small">Department</label>
                    <select id="prog-dept" name="department_id" class="form-select">
                        <option value="">Optional</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <div>
                        <label for="prog-dur" class="form-label small">Terms *</label>
                        <input id="prog-dur" type="number" min="1" max="20" name="duration_terms" value="2" class="form-control" required>
                    </div>
                    <div>
                        <label for="prog-credits" class="form-label small">Credits</label>
                        <input id="prog-credits" type="number" min="1" max="400" name="total_credits" class="form-control" placeholder="132">
                    </div>
                </div>
                <div class="md:col-span-6 text-end">
                    <button class="btn btn-primary btn-sm">Add {{ $labels['program'] }}</button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Code</th><th>Name</th><th>Level</th><th>Department</th><th>Duration</th><th>Credits</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($programs as $program)
                            <tr>
                                <td class="font-semibold">{{ $program->program_code }}</td>
                                <td>{{ $program->program_name }}</td>
                                <td>{{ \App\Models\AcademicProgram::LEVELS[$program->level] ?? $program->level }}</td>
                                <td>{{ $program->department?->name ?? '—' }}</td>
                                <td>{{ $program->duration_terms }} {{ strtolower($labels['terms']) }}</td>
                                <td>{{ $program->total_credits ?? '—' }}</td>
                                <td>{{ $program->status }}</td>
                                <td>
                                    <form method="POST" action="{{ route('academic.structure.programs.status', $program->id) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $program->status === 'Active' ? 'Archived' : 'Active' }}">
                                        <button class="btn btn-outline-secondary btn-sm">{{ $program->status === 'Active' ? 'Archive' : 'Activate' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted">No {{ strtolower($labels['programs']) }} configured yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-xl border border-[#E5E8ED] p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-[#14243B] mb-0">Grading Scale &amp; GPA Points</h3>
                    <p class="text-xs text-[#667085] mb-0">Used automatically on transcripts, report cards, and GPA/CGPA calculations. Leave empty to use the default preset for your grading mode.</p>
                </div>
                <form method="POST" action="{{ route('academic.structure.scales.preset') }}" class="flex flex-wrap gap-2 items-center">
                    @csrf
                    <select name="mode" class="form-select form-select-sm w-auto">
                        @foreach(\App\Services\InstitutionProfile::GRADING_MODES as $key => $label)
                            <option value="{{ $key }}" @selected(($school->grading_mode ?? 'percentage') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-outline-primary btn-sm">Apply Preset</button>
                </form>
            </div>

            <form method="POST" action="{{ route('academic.structure.scales.store') }}" class="grid grid-cols-2 md:grid-cols-6 gap-2 items-end">
                @csrf
                <div><label for="gs-letter" class="form-label small">Grade *</label><input id="gs-letter" name="grade_letter" class="form-control" required placeholder="A+"></div>
                <div><label for="gs-min" class="form-label small">Min % *</label><input id="gs-min" type="number" step="0.01" min="0" max="100" name="min_percentage" class="form-control" required></div>
                <div><label for="gs-max" class="form-label small">Max % *</label><input id="gs-max" type="number" step="0.01" min="0" max="100" name="max_percentage" class="form-control" required></div>
                <div><label for="gs-pts" class="form-label small">Points *</label><input id="gs-pts" type="number" step="0.01" min="0" max="10" name="grade_points" class="form-control" required></div>
                <div><label for="gs-status" class="form-label small">Outcome</label><select id="gs-status" name="status_label" class="form-select"><option>Pass</option><option>Fail</option></select></div>
                <div><button class="btn btn-primary btn-sm w-full">Add Band</button></div>
            </form>

            <div class="overflow-x-auto">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Grade</th><th>Range (%)</th><th>Grade Points</th><th>Outcome</th><th>Remarks</th><th></th></tr></thead>
                    <tbody>
                        @forelse($scales as $scale)
                            <tr>
                                <td class="font-bold">{{ $scale->grade_letter }}</td>
                                <td>{{ number_format($scale->min_percentage, 2) }} – {{ number_format($scale->max_percentage, 2) }}%</td>
                                <td>{{ number_format($scale->grade_points, 2) }}</td>
                                <td>{{ $scale->status_label }}</td>
                                <td>{{ $scale->remarks ?: '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('academic.structure.scales.destroy', $scale->id) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No custom grading bands saved yet. Default preset for <strong>{{ $school->grading_mode ?? 'percentage' }}</strong> is active automatically.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
