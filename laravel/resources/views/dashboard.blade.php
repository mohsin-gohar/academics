<x-app-layout title="Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Dashboard</h2>
            <p class="text-gray-600">Welcome back, {{ Auth::user()->full_name }}.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Your Role</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ ucfirst(Auth::user()->role) }}</h3>
                <p class="text-sm text-indigo-600 mt-2">{{ Auth::user()->school_id ? 'School ID: ' . Auth::user()->school_id : 'Platform Admin' }}</p>
            </div>

            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">School</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ optional(Auth::user()->school)->school_name ?? '—' }}</h3>
            </div>

            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Status</p>
                <h3 class="text-2xl font-bold text-green-600 mt-1">Active</h3>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-3 bg-indigo-50 border border-indigo-100 rounded-lg text-indigo-700 hover:bg-indigo-100">
                    <i class="fas fa-user w-5"></i> My Profile
                </a>
                <a href="{{ route('logout') }}" class="flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-100 rounded-lg text-red-700 hover:bg-red-100">
                    <i class="fas fa-sign-out-alt w-5"></i> Sign Out
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
