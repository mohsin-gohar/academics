<x-app-layout title="Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-[#14243B]">Workspace Overview</h2>
            <p class="text-[#667085]">Welcome back, {{ Auth::user()->full_name }}.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Your Role</p>
                <h3 class="text-2xl font-bold text-[#14243B] mt-1">{{ ucwords(str_replace('_', ' ', Auth::user()->role)) }}</h3>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">School</p>
                <h3 class="text-xl font-bold text-[#14243B] mt-1">{{ optional(Auth::user()->school)->school_name ?? 'Platform Administration' }}</h3>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Account Status</p>
                <h3 class="text-2xl font-bold text-[#168F8A] mt-1">Active</h3>
            </div>
        </div>
    </div>
</x-app-layout>
