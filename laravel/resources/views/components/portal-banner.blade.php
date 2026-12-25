@php
    $links = match ($role) {
        'student' => ['#attendance'=>'Attendance','#results'=>'Results','#tasks'=>'Assignments','#fees'=>'Fees','#events'=>'Events','campus.league'=>'Badge league','campus.labs'=>'Book a lab','campus.careers'=>'Jobs & CV'],
        'school_admin', 'admin' => ['student.students.create'=>'Admit student','academic.classes.index'=>'Classes','academic.sections.index'=>'Sections','school-admin.announcements.create'=>'Post notice','campus.labs'=>'Lab sessions','campus.careers'=>'Jobs'],
        'principal' => ['principal.workspace'=>'Approvals','academic.classes.index'=>'Classes','school-admin.announcements'=>'Notices'],
        'teacher' => ['#roster'=>'Take attendance','#assignments'=>'Assignments','teacher.courses.index'=>'Courses','campus.labs'=>'Lab sessions','campus.league'=>'League'],
        'accountant' => ['accountant.finance-desk'=>'Record payment','accountant.fees.create'=>'New invoice'],
        'librarian' => ['library.issues.create'=>'Issue a book','library.issues.index'=>'Manage loans'],
        'hr_manager' => ['hr.employees'=>'Employees','hr.leave'=>'Leave','hr.payroll'=>'Payroll'],
        'transport_manager' => ['transport.allocations.create'=>'Allocate route','transport.allocations.index'=>'Allocations'],
        'parent' => ['parent.children'=>'Children','parent.attendance'=>'Attendance','parent.grades'=>'Grades','parent.fees'=>'Fees','parent.messages'=>'Messages'],
        default => ['schools.directory'=>'Schools','notifications.index'=>'Notifications'],
    };
@endphp
<section class="ac-hero" aria-label="Portal shortcuts">
    <div class="ac-eyebrow"><i></i>{{ $role === 'student' ? 'Student portal' : ($role === 'parent' ? 'Parent portal' : 'Staff portal') }} · {{ today()->format('D, d M Y') }}</div>
    <h2>Welcome back, <em>{{ explode(' ', trim($authUser->full_name))[0] }}</em></h2>
    <p>{{ $schoolName ?: 'Academics' }} &nbsp; · &nbsp; {{ ucwords(str_replace('_',' ',$role)) }}</p>
    <nav aria-label="Quick actions">
        @foreach($links as $destination => $label)
            <a href="{{ str_starts_with($destination,'#') ? $destination : route($destination) }}">{{ $label }} <span aria-hidden="true">↗</span></a>
        @endforeach
    </nav>
</section>