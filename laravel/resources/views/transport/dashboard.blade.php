<x-app-layout title="Transport & Fleet">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B] mb-0">Transport &amp; Fleet Management</h2>
                <p class="text-sm text-[#667085] mb-0">Campus buses, routes, drivers, and active student allocations.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('transport.setup.index') }}" class="btn btn-outline-secondary btn-sm">Fleet Setup</a>
                <a href="{{ route('transport.allocations.index') }}" class="btn btn-primary btn-sm">Route Allocations</a>
            </div>
        </div>

        <x-dashboard-insights :insights="$insights" />

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Active Vehicles</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ $vehicles }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Routes</p>
                <h3 class="text-3xl font-extrabold text-[#315EAA] mb-0">{{ $routes }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Drivers</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ $drivers }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Assigned Students</p>
                <h3 class="text-3xl font-extrabold text-[#168F8A] mb-0">{{ $allocations }}</h3>
            </div>
        </div>
    </div>
</x-app-layout>
