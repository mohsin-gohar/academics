@php
    $sid = Auth::user()->school_id;
    $vehicles = \App\Models\TransportVehicle::where('school_id', $sid)->active()->count();
    $routes = \App\Models\TransportRoute::where('school_id', $sid)->count();
    $drivers = \App\Models\TransportDriver::where('school_id', $sid)->active()->count();
    $allocations = \App\Models\TransportAllocation::where('school_id', $sid)->where('status', 'active')->count();
@endphp
<x-app-layout title="Transport">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Transport & Fleet Management</h2>
                <p class="text-sm text-[#667085] mb-0">Campus buses, routes, drivers, and active student allocations.</p>
            </div>
            <a href="{{ route('transport.allocations.index') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#14243B] text-white">Route Allocations</a>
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
