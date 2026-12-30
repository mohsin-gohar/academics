<x-app-layout title="Class Roster & Examinations">
    <div class="space-y-6">
        <h2 class="text-2xl font-extrabold text-[#14243B]">Class roster &amp; examinations</h2>
        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5">
            <h3 class="font-bold">Assign or transfer a student</h3>
            <p>Transfers close the old membership and preserve its history.</p>
            <form method="POST" action="{{ route('academic.exam-desk.assign') }}" class="grid gap-2">@csrf
                <label for="roster-student">Student</label><select id="roster-student" name="student_id" required class="form-select">@foreach($students as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->student_number }})</option>@endforeach</select>
                <label for="roster-section">Section</label><select id="roster-section" name="section_id" required class="form-select">@foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->classModel?->class_name ?? '—' }} / {{ $section->section_name }}</option>@endforeach</select>
                <button class="btn btn-primary" @disabled($students->isEmpty() || $sections->isEmpty())>Save class membership</button>
            </form>
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Student</th><th>Class</th><th>Section</th><th>Action</th></tr></thead><tbody>
                @forelse($memberships as $member)
                <tr><td>{{ $member->student?->full_name ?? '—' }}</td><td>{{ $member->classModel?->class_name ?? '—' }}</td><td>{{ $member->section?->section_name ?? '—' }}</td><td><form method="POST" action="{{ route('academic.exam-desk.close-membership',$member->id) }}">@csrf<button class="btn btn-outline-secondary">Close membership</button></form></td></tr>
                @empty<tr><td colspan="4">No current memberships.</td></tr>@endforelse
            </tbody></table></div>{{ $memberships->links() }}
        </section>
        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5">
            <h3 class="font-bold">Subjects</h3>
            <form method="POST" action="{{ route('academic.exam-desk.subject') }}" class="grid gap-2">@csrf
                <label for="subject-code">Subject code</label><input id="subject-code" name="subject_code" required maxlength="20" class="form-control">
                <label for="subject-name">Subject name</label><input id="subject-name" name="subject_name" required maxlength="150" class="form-control">
                <label for="subject-credits">Credits</label><input type="number" id="subject-credits" name="credits" min="1" max="100" required value="1" class="form-control">
                <label for="subject-description">Description</label><textarea id="subject-description" name="description" maxlength="2000" class="form-control"></textarea>
                <button class="btn btn-primary">Add subject</button>
            </form>
            <ul class="list-group mt-3">@forelse($subjects as $subject)<li class="list-group-item d-flex justify-content-between align-items-center gap-2"><span>{{ $subject->subject_code }} — {{ $subject->subject_name }} ({{ $subject->status }})</span> <form class="d-inline" method="POST" action="{{ route('academic.exam-desk.subject-status',$subject->id) }}">@csrf<input type="hidden" name="status" value="{{ $subject->status === 'Active' ? 'Inactive' : 'Active' }}"><button class="btn btn-sm btn-outline-secondary">{{ $subject->status === 'Active' ? 'Deactivate' : 'Activate' }}</button></form></li>@empty<li class="list-group-item">No subjects.</li>@endforelse</ul>
        </section>
        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5">
            <h3 class="font-bold">Schedule examination</h3>
            <p>Scheduling freezes the current active class roster. Assign students before you schedule.</p>
            <form method="POST" action="{{ route('academic.exam-desk.schedule') }}" class="grid gap-2">@csrf
                <label for="exam-class">Class</label><select id="exam-class" name="class_id" required class="form-select">@foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->class_name }}</option>@endforeach</select>
                <label for="exam-subject">Subject</label><select id="exam-subject" name="subject_id" required class="form-select">@foreach($subjects->where('status','Active') as $subject)<option value="{{ $subject->id }}">{{ $subject->subject_name }}</option>@endforeach</select>
                <label for="exam-term">Academic term / semester (optional)</label><select id="exam-term" name="academic_term_id" class="form-select"><option value="">— Optional —</option>@foreach($terms ?? [] as $term)<option value="{{ $term->id }}" @selected($term->is_current)>{{ $term->name }} ({{ $term->code }})</option>@endforeach</select>
                <label for="exam-title">Title</label><input id="exam-title" name="title" required maxlength="200" class="form-control">
                <label for="exam-date">Exam date</label><input type="date" id="exam-date" name="exam_date" required class="form-control">
                <label for="exam-marks">Maximum marks</label><input type="number" id="exam-marks" name="max_marks" step="0.01" min="0.01" max="9999.99" required class="form-control">
                <button class="btn btn-primary" @disabled($classes->isEmpty() || $subjects->where('status','Active')->isEmpty())>Schedule and freeze roster</button>
            </form>
            <ul class="list-group mt-3">@forelse($exams as $exam)<li class="list-group-item"><a href="{{ route('academic.exam-desk.show',$exam->id) }}">{{ $exam->title }}</a> · {{ $exam->classModel?->class_name ?? '—' }} · {{ $exam->exam_date }} · {{ $exam->status }}</li>@empty<li class="list-group-item">No exams scheduled with a roster snapshot.</li>@endforelse</ul>{{ $exams->links() }}
        </section>
    </div>
</x-app-layout>
