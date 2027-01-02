<x-app-layout title="Course / Lecture Attendance">
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-extrabold text-[#14243B]">Course / Lecture Attendance</h2>
            <p class="text-sm text-[#667085] mb-0">Track attendance per course, subject, or batch lecture session — ideal for colleges, universities, and training centers.</p>
        </div>

        @if($canMark)
            <form method="GET" class="bg-white rounded-xl border border-[#E5E8ED] p-4 grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label for="ca-course" class="form-label small">Course / Subject</label>
                    <select id="ca-course" name="course_id" class="form-select">
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}" @selected($selectedCourse?->id === $course->id)>{{ $course->course_code }} — {{ $course->course_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ca-date" class="form-label small">Session Date</label>
                    <input id="ca-date" type="date" name="session_date" value="{{ $sessionDate }}" max="{{ today()->toDateString() }}" class="form-control">
                </div>
                <div>
                    <label for="ca-label" class="form-label small">Session / Lecture Label</label>
                    <input id="ca-label" name="session_label" value="{{ $sessionLabel }}" maxlength="60" class="form-control" placeholder="e.g. Lecture 1 / Lab">
                </div>
                <div>
                    <button class="btn btn-primary w-full">Load Roster</button>
                </div>
            </form>

            @if($selectedCourse)
                <section class="bg-white rounded-xl border border-[#E5E8ED] p-5 space-y-4">
                    <div class="flex flex-wrap justify-between items-center gap-2">
                        <h3 class="text-lg font-bold text-[#14243B] mb-0">{{ $selectedCourse->course_code }} — {{ $selectedCourse->course_name }}</h3>
                        <span class="badge bg-light text-dark border">{{ $sessionDate }} · {{ $sessionLabel }}</span>
                    </div>

                    @if($roster->isEmpty())
                        <p class="text-muted mb-0">No eligible active enrolled students found for this session.</p>
                    @else
                        <form method="POST" action="{{ route('course-attendance.store') }}" class="space-y-4">
                            @csrf
                            <input type="hidden" name="course_id" value="{{ $selectedCourse->id }}">
                            <input type="hidden" name="session_date" value="{{ $sessionDate }}">
                            <input type="hidden" name="session_label" value="{{ $sessionLabel }}">

                            <p class="text-muted small mb-0">Choose a status only for students you want to mark or correct. Unmarked and Keep saved leave records unchanged. Choose a status again to edit remarks. Bulk Present marks only unmarked eligible students.</p>
                            <div class="overflow-x-auto">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>ID</th><th>Student</th><th>Status</th><th>Remarks</th></tr></thead>
                                    <tbody>
                                        @foreach($roster as $st)
                                            @php $prev = $existing->get($st->id); @endphp
                                            <tr>
                                                <td>{{ $st->student_number }}</td>
                                                <td class="font-semibold">{{ $st->full_name }}</td>
                                                <td>
                                                    @if($prev)<span class="small d-block text-muted">Saved: {{ ucfirst($prev->status) }}</span>@endif
                                                    <select aria-label="Attendance for {{ $st->full_name }}" name="entries[{{ $st->id }}][status]" class="form-select form-select-sm" style="max-width:150px;">
                                                        <option value="">{{ $prev ? 'Keep saved' : 'Unmarked' }}</option>
                                                        @foreach(\App\Models\CourseAttendance::STATUSES as $status)
                                                            <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td>
                                                    <input name="entries[{{ $st->id }}][remarks]" value="{{ $prev?->remarks }}" maxlength="255" class="form-control form-control-sm" placeholder="Optional note">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-end">
                                <button type="submit" class="btn btn-primary">Save Session Attendance</button>
                                <button type="submit" name="bulk_present" value="1" class="btn btn-outline-primary">Mark unmarked eligible students present</button>
                            </div>
                        </form>
                    @endif
                </section>

                <section class="bg-white rounded-xl border border-[#E5E8ED] p-5">
                    <h3 class="text-base font-bold text-[#14243B] mb-3">Recent Session History</h3>
                    <div class="overflow-x-auto">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Date</th><th>Session</th><th>Student</th><th>Status</th><th>Remarks</th></tr></thead>
                            <tbody>
                                @forelse($records as $rec)
                                    <tr>
                                        <td>{{ $rec->session_date?->format('d M Y') }}</td>
                                        <td>{{ $rec->session_label }}</td>
                                        <td>{{ $rec->student?->full_name }}</td>
                                        <td><span class="badge bg-{{ in_array($rec->status, ['present','late'], true) ? 'success' : ($rec->status === 'excused' ? 'secondary' : 'danger') }}">{{ ucfirst($rec->status) }}</span></td>
                                        <td>{{ $rec->remarks ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted">No session attendance recorded yet for this course.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $records->links() }}</div>
                </section>
            @else
                <div class="bg-white rounded-xl border border-[#E5E8ED] p-5 text-muted">No active courses available yet.</div>
            @endif
        @else
            <section class="bg-white rounded-xl border border-[#E5E8ED] p-5">
                <h3 class="text-base font-bold text-[#14243B] mb-3">Attendance Rate by Course</h3>
                <div class="overflow-x-auto">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Course</th><th>Student</th><th>Sessions Recorded</th><th>Present / Late</th><th>Rate</th></tr></thead>
                        <tbody>
                            @forelse($summary as $row)
                                @php $rate = $row->total > 0 ? round(($row->attended / $row->total) * 100, 1) : 0; @endphp
                                <tr>
                                    <td class="font-semibold">{{ $row->course?->course_code }} — {{ $row->course?->course_name }}</td>
                                    <td>{{ $row->student?->full_name }}</td>
                                    <td>{{ $row->total }}</td>
                                    <td>{{ $row->attended }}</td>
                                    <td><strong>{{ $rate }}%</strong></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted">No course/lecture attendance recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="bg-white rounded-xl border border-[#E5E8ED] p-5">
                <h3 class="text-base font-bold text-[#14243B] mb-3">Session Records</h3>
                <div class="overflow-x-auto">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Date</th><th>Course</th><th>Session</th><th>Student</th><th>Status</th><th>Remarks</th></tr></thead>
                        <tbody>
                            @forelse($records as $rec)
                                <tr>
                                    <td>{{ $rec->session_date?->format('d M Y') }}</td>
                                    <td>{{ $rec->course?->course_code }} — {{ $rec->course?->course_name }}</td>
                                    <td>{{ $rec->session_label }}</td>
                                    <td>{{ $rec->student?->full_name }}</td>
                                    <td><span class="badge bg-{{ in_array($rec->status, ['present','late'], true) ? 'success' : ($rec->status === 'excused' ? 'secondary' : 'danger') }}">{{ ucfirst($rec->status) }}</span></td>
                                    <td>{{ $rec->remarks ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-muted">No session records available.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $records->links() }}</div>
            </section>
        @endif
    </div>
</x-app-layout>
