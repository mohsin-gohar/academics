<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        indigo: { 500: '#4f46e5', 600: '#4338ca', 700: '#3730a3' },
                    }
                }
            }
        }
    </style>
    <style>body { font-family: 'Inter', sans-serif; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50">

    @livewireStyles

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-xl transform -translate-x-full transition-transform duration-300 sm:translate-x-0">
        <div class="flex h-16 items-center justify-between px-4 border-b border-gray-200">
            <div class="flex items-center gap-2">
                <div class="bg-indigo-600 rounded-lg p-2">
                    <i class="fas fa-school text-white"></i>
                </div>
                <span class="font-bold text-gray-900 text-sm">{{ config('app.name') }}</span>
            </div>
            <button @click.prevent="toggleSidebar" class="text-gray-400 hover:text-gray-600 sm:hidden">
                <i class="fas fa-chevron-left"></i>
            </button>
        </div>

        <nav class="mt-2 px-2 space-y-1">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-600' : 'text-gray-600 hover:bg-gray-100' }}">
                <i class="fas fa-tachometer-alt w-5"></i> Dashboard
            </a>

            @canany(['students.manage', 'teachers.manage', 'fees.manage', 'hr.manage', 'library.manage', 'transport.manage'])
            <div class="px-2">
                <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Management</h3>
                <a href="{{ route('students.index', absolute: false) }}" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-user-graduate w-5"></i> Students
                </a>
                <a href="{{ route('courses.index', absolute: false) }}" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-book-open w-5"></i> Courses
                </a>
                <a href="{{ route('fees.index', absolute: false) }}" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-file-invoice-dollar w-5"></i> Fees
                </a>
                @can('hr.manage')
                <a href="{{ route('hr.dashboard') }}" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-users-gear w-5"></i> HR
                </a>
                @endcan
                @can('library.manage')
                <a href="{{ route('library.dashboard') }}" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-book w-5"></i> Library
                </a>
                @endcan
                @can('transport.manage')
                <a href="{{ route('transport.dashboard') }}" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-bus w-5"></i> Transport
                </a>
                @endcan
            </div>
            @endcanany

            <div class="px-2">
                <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Settings</h3>
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-user w-5"></i> Profile
                </a>
            </div>
        </nav>

        <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-200">
            <form method="POST" action="{{ route('logout') }}" @submit.prevent class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg bg-red-50 text-red-700 hover:bg-red-100">
                @csrf
                <i class="fas fa-sign-out-alt w-5"></i>
                <span>Logout</span>
            </form>
        </div>
    </aside>

    <!-- Mobile overlay -->
    <div class="fixed inset-0 z-40 bg-black opacity-50 hidden sm:hidden" @click="toggleSidebar"></div>

    <!-- Top nav -->
    <header class="fixed left-64 right-0 top-0 z-40 h-16 bg-white border-b border-gray-200 flex items-center justify-between px-4 sm:px-6 sm:left-64">
        <div class="flex items-center gap-3">
            <button class="text-gray-400 hover:text-gray-600 sm:hidden">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="text-sm font-semibold text-gray-700">{{ $title ?? $pageTitle ?? 'Dashboard' }}</h1>
        </div>
        <div class="flex items-center gap-4">
            <span class="hidden sm:block text-sm text-gray-600">{{ Auth::user()->full_name }}</span>
            <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->full_name) }}&background=4f46e5&color=fff" class="w-8 h-8 rounded-full" alt="Avatar">
        </div>
    </header>

    <main class="mt-16 sm:mt-16 sm:ml-64 p-4 sm:p-6">
        {{ $slot }}
    </main>

    @livewireScripts
    <script>
        function toggleSidebar() {
            const s = document.getElementById('sidebar');
            s.classList.toggle('-translate-x-full');
        }
    </script>
</body>
</html>
