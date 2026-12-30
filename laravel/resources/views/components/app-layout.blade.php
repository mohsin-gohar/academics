<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Workspace' }} — {{ config('app.name', 'Academics ERP') }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])

    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #F6F7F9; color: #182230; }
        h1, h2, h3, h4, .brand-heading { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.02em; }
        a { text-decoration: none; }
    </style>
</head>
<body class="dashboard-shell bg-[#F6F7F9] text-[#182230]">
@php
    $authUser = Auth::user();
    $role = $authUser->role ?? 'student';
    $schoolName = optional($authUser?->school)->school_name;
@endphp

    <div id="sidebar-backdrop" class="fixed inset-0 z-45 bg-black/40 hidden sm:hidden" aria-hidden="true" onclick="toggleSidebar()"></div>
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-[#14243B] text-slate-200 shadow-xl transform -translate-x-full transition-transform duration-300 sm:translate-x-0 flex flex-col">
        <div class="flex h-16 items-center justify-between px-5 border-b border-white/10">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-white">
                <div class="bg-[#168F8A] rounded-lg w-9 h-9 flex items-center justify-center shadow">
                    <i class="fas fa-graduation-cap text-white text-sm"></i>
                </div>
                <div>
                    <div class="font-bold text-white text-sm brand-heading leading-tight">Academics ERP</div>
                    <div class="text-[11px] text-slate-400 truncate max-w-[145px]">{{ $schoolName ?: 'Platform Console' }}</div>
                    @if($authUser?->school_id)<div class="text-[10px] text-[#7dd3d0] font-semibold">{{ $institutionTypeLabel ?? 'School' }}</div>@endif
                </div>
            </a>
            <button type="button" id="sidebar-close" aria-label="Close navigation" onclick="toggleSidebar()" class="text-slate-400 hover:text-white sm:hidden">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-sm">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium {{ request()->routeIs('dashboard', '*-admin.dashboard', '*.dashboard') ? 'bg-[#315EAA] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                <i class="fas fa-chart-pie w-5 text-center"></i> Dashboard
            </a>

            @if($role === 'super_admin')
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Platform</div>
                <a href="{{ route('super-admin.schools.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-building-columns w-5 text-center"></i> School Management
                </a>
                <a href="{{ route('schools.directory') }}" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-globe w-5 text-center"></i> Public Directory
                </a>
            @endif

            @if(in_array($role, ['school_admin','admin','super_admin'], true))
                <a href="{{ route('contact-inbox.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Contact Inbox</a>
            @endif
            @if(in_array($role, ['school_admin','admin','principal','accountant'], true))
                <a href="{{ route('school-admin.reports.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">School Reports</a>
            @endif
            @if(in_array($role, ['school_admin', 'admin'], true))
                <a href="{{ route('school-admin.settings.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">School Settings</a>
                <a href="{{ route('school-assets.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('school-assets.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">Asset Register</a>
                <a href="{{ route('school-admin.accounts.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">School Accounts</a>
            @endif
            @if(in_array($role, ['super_admin', 'school_admin', 'admin'], true))
                <a href="{{ route('school-groups.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-building w-5 text-center"></i> School Branches</a>
            @endif

            @if(in_array($role, ['school_admin', 'admin', 'principal', 'teacher'], true))
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Academics</div>
                @if(in_array($role, ['school_admin', 'admin', 'principal'], true))
                    <a href="{{ route('admission-followups.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admission-followups.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-list-check w-5 text-center"></i> Admission Follow-ups</a>
                    <a href="{{ route('admissions.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admissions.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-user-plus w-5 text-center"></i> Admissions</a>
                    <a href="{{ route('student.students.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('student.students.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-user-graduate w-5 text-center"></i> Students
                    </a>
                @endif
                <a href="{{ route('teacher.courses.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('teacher.courses.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <i class="fas fa-book-open w-5 text-center"></i> Courses
                </a>
                @if($role === 'teacher')
                    <a href="{{ route('teacher.online-assignments.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Online Assignments</a>
                    <a href="{{ route('teacher.dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-clipboard-check w-5 text-center"></i> Attendance & Tasks</a>
                @else
                    <a href="{{ route('academic.structure.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('academic.structure.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-layer-group w-5 text-center"></i> Terms, Programs &amp; GPA</a>
                    <a href="{{ route('academic.classes.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Classes</a>
                    <a href="{{ route('academic.exam-desk.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Class roster &amp; exams</a>
                    <a href="{{ route('academic.enrollments.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Enrollment</a>
                    <a href="{{ route('academic.sections.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Sections</a>
                @endif
                @if(in_array($role, ['school_admin', 'admin', 'principal'], true))
                    <a href="{{ route('school-admin.announcements') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('school-admin.announcements*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-bullhorn w-5 text-center"></i> Announcements
                    </a>
                @endif
            @endif

            @if(in_array($role,['school_admin','admin','principal','accountant'],true))
                <a href="{{ route('campus-targets.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-bullseye w-5 text-center"></i> Campus Targets</a>
            @endif
            @if(in_array($role, ['school_admin', 'admin', 'principal', 'accountant'], true))
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Finance</div>
                @can('fees.manage')
                <a href="{{ route('accountant.finance-desk') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('accountant.finance-desk', 'accountant.fees.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <i class="fas fa-file-invoice-dollar w-5 text-center"></i> Fees &amp; Invoices
                </a>
                <a href="{{ route('accountant.fee-structures.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('accountant.fee-structures.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <i class="fas fa-layer-group w-5 text-center"></i> Fee Structures
                </a>
                <a href="{{ route('accountant.ledger') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('accountant.ledger') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-file-invoice w-5 text-center"></i> Fee Statements</a>
                @endcan
                <a href="{{ route('principal.expenses') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('principal.expenses*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <i class="fas fa-receipt w-5 text-center"></i> Campus Expenses
                </a>
            @endif

            @if(in_array($role, ['school_admin', 'admin', 'principal', 'hr_manager', 'librarian', 'transport_manager'], true))
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operations</div>
                @if(in_array($role, ['school_admin', 'admin', 'hr_manager'], true))
                    <a href="{{ route('hr.organization.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">HR Organization</a>
                    <a href="{{ route('hr.employees') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('hr.employees*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-id-badge w-5 text-center"></i> HR Employees
                    </a>
                    <a href="{{ route('hr.leave') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('hr.leave*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-calendar-minus w-5 text-center"></i> Leave Requests
                    </a>
                    <a href="{{ route('hr.payroll') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('hr.payroll*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-money-check-dollar w-5 text-center"></i> Payroll
                    </a>
                @endif
                @if(in_array($role, ['school_admin', 'admin', 'librarian'], true))
                    <a href="{{ route('library.catalog.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Library Catalog</a>
                    <a href="{{ route('library.issues.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('library.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-book w-5 text-center"></i> Library Circulation
                    </a>
                @endif
                @if(in_array($role, ['school_admin', 'admin', 'transport_manager'], true))
                    <a href="{{ route('transport.setup.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Transport Setup</a>
                    <a href="{{ route('transport.allocations.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('transport.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-bus w-5 text-center"></i> Transport Fleet
                    </a>
                @endif
            @endif

            @if(in_array($role,['school_admin','admin','principal','student'],true))
                @if(in_array($role,['school_admin','admin'],true) || ($careerEnabled ?? false))
                <a href="{{ route('career.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('career.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-briefcase w-5 text-center"></i> Career &amp; Placement</a>
                @endif
                @if(in_array($role,['school_admin','admin'],true) || ($recognitionEnabled ?? false))
                <a href="{{ route('recognition.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('recognition.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-award w-5 text-center"></i> Recognition &amp; Badges</a>
                @endif
                <a href="{{ route('campus-activities.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('campus-activities.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-calendar-check w-5 text-center"></i> Campus Activities</a>
            @endif
            @if(in_array($role,['school_admin','admin','principal','student','parent'],true))
                <a href="{{ route('credentials.certificates.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('credentials.certificates.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-certificate w-5 text-center"></i> Certificates</a>
                <a href="{{ route('student-support.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-headset w-5 text-center"></i> Student Support Desk</a>
            @endif
            @if($role === 'student')
                <a href="{{ route('credentials.transcript') }}" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-file-lines w-5 text-center"></i> My {{ $institutionLabels['credential'] ?? 'Transcript' }}</a>
                <a href="{{ route('credentials.id-card') }}" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-id-card w-5 text-center"></i> My ID Card</a>
                <a href="{{ route('student.attendance-history') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-calendar-days w-5 text-center"></i> Attendance History</a>
                <a href="{{ route('student.fees') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-wallet w-5 text-center"></i> My Fee Statement</a>
                <a href="{{ route('student.assignments.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">My Assignments</a>
            @endif
            @if($role === 'parent')
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Family Portal</div>
                <a href="{{ route('parent.children') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-children w-5 text-center"></i> My Children
                </a>
                <a href="{{ route('parent.attendance') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Attendance</a>
                <a href="{{ route('parent.grades') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Grades</a>
                <a href="{{ route('parent.leave-requests') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Leave Requests</a>
                <a href="{{ route('parent.fees') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-wallet w-5 text-center"></i> Fee Statements
                </a>
                <a href="{{ route('parent.messages') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-comments w-5 text-center"></i> Messages
                </a>
            @endif

            @if(in_array($role, ['school_admin','admin','principal','teacher','student','parent'], true))
                <a href="{{ route('course-attendance.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('course-attendance.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-user-check w-5 text-center"></i> Course Attendance</a>
                <a href="{{ route('curriculum.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-list-ol w-5 text-center"></i> Course Progress</a>
                <a href="{{ route('timetable.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"><i class="fas fa-clock w-5 text-center"></i> Timetable</a>
            @endif
            @if($authUser?->school_id && ($authUser->isStudent() || $authUser->isStaff()))
                <a href="{{ route('leave.self') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">My Leave Requests</a>
            @endif
            @if($role === 'principal')
                <a href="{{ route('principal.workspace') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Approvals Workspace</a>
            @endif
            <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Account</div>
            @if($authUser?->school_id)
                <a href="{{ route('messages.index') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('messages.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span class="flex items-center gap-3"><i class="fas fa-envelope w-5 text-center"></i> Messages</span>
                    @if(($unreadMessagesCount ?? 0) > 0)<span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#168F8A] text-white">{{ $unreadMessagesCount }}</span>@endif
                </a>
                <a href="{{ route('campus-alerts.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('campus-alerts.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"><i class="fas fa-triangle-exclamation w-5 text-center"></i> Campus Notices</a>
            @endif
            <a href="{{ route('notifications.index') }}"  class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('notifications.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                <i class="fas fa-bell w-5 text-center"></i> Notifications
            </a>
            @if(!session()->has('clerk_auth') && app(\App\Services\ClerkAuthentication::class)->configured())
                <a href="{{ route('clerk.connect-page') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">Connect Clerk Account</a>
            @endif
            <a href="{{ route('profile.edit') }}"  class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('profile.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                <i class="fas fa-user-cog w-5 text-center"></i> My Profile
            </a>
            <a href="{{ route('home') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                <i class="fas fa-arrow-up-right-from-square w-5 text-center"></i> Public Website
            </a>
        </nav>

        <div class="p-4 border-t border-white/10">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 text-sm font-medium rounded-lg bg-red-500/15 text-red-200 hover:bg-red-500/25 transition">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Top nav -->
    <header class="fixed left-0 sm:left-64 right-0 top-0 z-40 h-16 bg-white border-b border-[#E5E8ED] flex items-center justify-between px-4 sm:px-6">
        <div class="flex items-center gap-3">
            <button id="sidebar-toggle" type="button" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false" onclick="toggleSidebar()" class="text-gray-500 hover:text-gray-800 sm:hidden">
                <i class="fas fa-bars text-lg"></i>
            </button>
            <h1 class="text-base font-bold text-[#14243B] mb-0 brand-heading">{{ $title ?? $pageTitle ?? 'Workspace' }}</h1>
        </div>
        <div class="flex items-center gap-3">
            <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#D6E4F0] text-[#14243B]">
                {{ ucwords(str_replace('_', ' ', $role)) }}
            </span>
            <span class="hidden sm:block text-sm font-medium text-gray-700">{{ $authUser->full_name ?? 'User' }}</span>
            <div class="w-8 h-8 rounded-full bg-[#315EAA] text-white font-bold text-xs flex items-center justify-center">
                {{ strtoupper(substr($authUser->full_name ?? 'U', 0, 2)) }}
            </div>
        </div>
    </header>

    <main class="pt-20 sm:ml-64 px-4 sm:px-6 pb-10">
        @if(($campusAlertBanner ?? collect())->isNotEmpty())
            <section aria-label="Active campus notices" class="mb-4">
                @foreach($campusAlertBanner as $notice)
                    <article class="alert alert-warning mb-2" data-testid="campus-notice">
                        <div class="small fw-semibold">{{ $notice->alert_type }} · Until {{ $notice->end_date->format('Y-m-d') }}</div>
                        <div class="fw-bold">{{ $notice->title }}</div>
                        <p class="mb-1 text-break">{{ $notice->message }}</p>
                    </article>
                @endforeach
                <a href="{{ route('campus-alerts.index') }}">View campus notices</a>
            </section>
        @endif
        @if (session('success'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center gap-2">
                <i class="fas fa-check-circle text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 flex items-center gap-2">
                <i class="fas fa-exclamation-circle text-red-600"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                <ul class="mb-0 ps-4 list-disc">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>

    <script>
        const navigationMedia = window.matchMedia('(min-width: 640px)');
        const sidebar = document.getElementById('sidebar');
        const navigationToggle = document.getElementById('sidebar-toggle');
        const navigationClose = document.getElementById('sidebar-close');
        const backdrop = document.getElementById('sidebar-backdrop');
        function setSidebar(open, focus = false) {
            const desktop = navigationMedia.matches;
            sidebar.classList.toggle('-translate-x-full', !open && !desktop);
            sidebar.inert = !desktop && !open;
            sidebar.setAttribute('aria-hidden', String(!desktop && !open));
            backdrop.classList.toggle('hidden', desktop || !open);
            navigationToggle.setAttribute('aria-expanded', String(open && !desktop));
            navigationToggle.setAttribute('aria-label', 'Open navigation');
            if (focus && !desktop) (open ? navigationClose : navigationToggle)?.focus();
        }
        function toggleSidebar() {
            if (!navigationMedia.matches) setSidebar(sidebar.classList.contains('-translate-x-full'), true);
        }
        setSidebar(false);
        navigationMedia.addEventListener('change', () => setSidebar(false));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !navigationMedia.matches && !sidebar.inert) setSidebar(false, true);
        });
    </script>
</body>
</html>
