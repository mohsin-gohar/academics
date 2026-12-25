<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Workspace' }} — {{ config('app.name', 'Academics ERP') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: '#14243B',
                        brand: '#315EAA',
                        teal: '#168F8A',
                        indigo: { 50: '#eef4ff', 100: '#dbe8fe', 500: '#315EAA', 600: '#274d8f', 700: '#14243B' }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #F6F7F9; color: #182230; }
        h1, h2, h3, h4, .brand-heading { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.02em; }
        a { text-decoration: none; }
    </style>
    <link rel="stylesheet" href="{{ asset('portal.css') }}?v=2">
</head>
<body class="bg-[#F6F7F9] text-[#182230]">
@php
    $authUser = Auth::user();
    $role = $authUser->role ?? 'student';
    $schoolName = optional($authUser?->school)->school_name;
@endphp

    <button type="button" id="ac-shade" aria-label="Dismiss navigation" onclick="toggleSidebar()" hidden></button>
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
                </div>
            </a>
            <button type="button" aria-label="Close menu" onclick="toggleSidebar()" class="text-slate-400 hover:text-white sm:hidden">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-sm">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium {{ request()->routeIs('dashboard', '*-admin.dashboard', '*.dashboard') ? 'bg-[#315EAA] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                <i class="fas fa-chart-pie w-5 text-center"></i> Dashboard
            </a>

            @if($role === 'student')
                @foreach(['attendance'=>'Attendance','results'=>'Results','tasks'=>'Assignments','fees'=>'Fees','events'=>'Events'] as $id => $label)
                    <a class="ac-nav" href="{{ route('student.dashboard') }}#{{ $id }}"><i class="fas fa-angle-right"></i>{{ $label }}</a>
                @endforeach
            @endif
            @if(in_array($role, ['student', ...\App\Http\Controllers\Campus\CampusController::ACADEMIC], true))
                <a class="ac-nav" href="{{ route('campus.league') }}"><i class="fas fa-trophy"></i>Badge league</a>
                <a class="ac-nav" href="{{ route('campus.labs') }}"><i class="fas fa-desktop"></i>Lab booking</a>
            @endif
            @if(in_array($role, ['student', ...\App\Http\Controllers\Campus\CampusController::CAREERS], true))
                <a class="ac-nav" href="{{ route('campus.careers') }}"><i class="fas fa-briefcase"></i>{{ $role === 'student' ? 'Jobs & CV' : 'Job board' }}</a>
            @endif
            @if($role === 'super_admin')
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Platform</div>
                <a href="{{ route('super-admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-building-columns w-5 text-center"></i> All Schools & Plans
                </a>
                <a href="{{ route('schools.directory') }}" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-globe w-5 text-center"></i> Public Directory
                </a>
            @endif

            @if(in_array($role, ['school_admin', 'admin', 'principal', 'teacher'], true))
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Academics</div>
                @if(in_array($role, ['school_admin', 'admin', 'principal'], true))
                    <a href="{{ route('student.students.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('student.students.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-user-graduate w-5 text-center"></i> Students
                    </a>
                @endif
                <a href="{{ route('teacher.courses.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('teacher.courses.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <i class="fas fa-book-open w-5 text-center"></i> Courses
                </a>
                @if($role === 'teacher')
                <a href="{{ route('teacher.dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-clipboard-check w-5 text-center"></i> Attendance & Tasks
                </a>
                @else
                    <a href="{{ route('academic.classes.index') }}" class="ac-nav"><i class="fas fa-layer-group"></i>Classes</a>
                    <a href="{{ route('academic.sections.index') }}" class="ac-nav"><i class="fas fa-users"></i>Sections</a>
                @endif
                @if(in_array($role, ['school_admin', 'admin', 'principal'], true))
                    <a href="{{ route('school-admin.announcements') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('school-admin.announcements*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-bullhorn w-5 text-center"></i> Announcements
                    </a>
                @endif
            @endif

            @if(in_array($role, ['school_admin', 'admin', 'principal', 'accountant'], true))
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Finance</div>
                @if($role !== 'principal')
                <a href="{{ route('accountant.finance-desk') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('accountant.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <i class="fas fa-file-invoice-dollar w-5 text-center"></i> Fees & Invoices
                </a>
                @endif
                <a href="{{ route('principal.expenses') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('principal.expenses*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <i class="fas fa-receipt w-5 text-center"></i> Campus Expenses
                </a>
            @endif

            @if(in_array($role, ['school_admin', 'admin', 'principal', 'hr_manager', 'librarian', 'transport_manager'], true))
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operations</div>
                @if(in_array($role, ['school_admin', 'admin', 'hr_manager'], true))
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
                    <a href="{{ route('library.issues.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('library.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-book w-5 text-center"></i> Library Circulation
                    </a>
                @endif
                @if(in_array($role, ['school_admin', 'admin', 'transport_manager'], true))
                    <a href="{{ route('transport.allocations.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('transport.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <i class="fas fa-bus w-5 text-center"></i> Transport Fleet
                    </a>
                @endif
            @endif

            @if($role === 'parent')
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Family Portal</div>
                <a href="{{ route('parent.children') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-children w-5 text-center"></i> My Children
                </a>
                <a href="{{ route('parent.fees') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-wallet w-5 text-center"></i> Fee Statements
                </a>
                <a href="{{ route('parent.messages') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <i class="fas fa-comments w-5 text-center"></i> Messages
                </a>
            @endif

            <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Account</div>
            <a href="{{ route('notifications.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('notifications.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                <i class="fas fa-bell w-5 text-center"></i> Notifications
            </a>
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('profile.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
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
            <button type="button" id="ac-menu" aria-controls="sidebar" aria-expanded="false" aria-label="Open menu" onclick="toggleSidebar()" class="text-gray-500 hover:text-gray-800 sm:hidden">
                <i class="fas fa-bars text-lg"></i>
            </button>
            <h1 class="text-base font-bold text-[#14243B] mb-0 brand-heading">{{ $title ?? $pageTitle ?? 'Workspace' }}</h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('notifications.index') }}" class="ac-bell" aria-label="Notifications"><i class="far fa-bell"></i></a>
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

        @if(request()->routeIs('*.dashboard'))
            @include('components.portal-banner')
        @endif
        {{ $slot }}
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const menuButton = document.getElementById('ac-menu');
        const drawer = document.getElementById('sidebar');
        const mobileLayout = matchMedia('(max-width: 899px)');
        function showMenu(open) {
            drawer.classList.toggle('ac-open', open);
            drawer.inert = mobileLayout.matches && !open;
            menuButton.setAttribute('aria-expanded', String(open));
            document.getElementById('ac-shade').hidden = !open;
            if (open) drawer.querySelector('button').focus();
        }
        function toggleSidebar() {
            showMenu(!drawer.classList.contains('ac-open'));
            if (drawer.inert) menuButton.focus();
        }
        drawer.addEventListener('click', event => {
            if (event.target.closest('a') && mobileLayout.matches) showMenu(false);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && drawer.classList.contains('ac-open')) toggleSidebar();
        });
        mobileLayout.addEventListener('change', () => showMenu(false));
        showMenu(false);
    </script>
</body>
</html>
