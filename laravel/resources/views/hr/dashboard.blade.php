@php
    $sid = Auth::user()->school_id;
    $empCount = \App\Models\EmployeeProfile::where('school_id', $sid)->count();
    $deptCount = \App\Models\Department::where('school_id', $sid)->count();
    $pendingLeave = \App\Models\LeaveRequest::where('school_id', $sid)->where('status', 'Pending')->count();
    $payrollCount = \App\Models\PayrollPeriod::where('school_id', $sid)->count();
@endphp
<x-app-layout title="HR Dashboard">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Human Resources & Payroll</h2>
                <p class="text-sm text-[#667085] mb-0">Faculty profiles, departments, leave approvals, and monthly payroll.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('hr.employees') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#14243B] text-white">Employees</a>
                <a href="{{ route('hr.leave') }}" class="px-4 py-2 rounded-lg text-sm font-semibold border border-[#E5E8ED] bg-white text-[#14243B]">Leave Requests</a>
                <a href="{{ route('hr.payroll') }}" class="px-4 py-2 rounded-lg text-sm font-semibold border border-[#E5E8ED] bg-white text-[#14243B]">Payroll</a>
            </div>
        </div>

        <x-dashboard-insights :insights="$insights" />

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Employees</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ $empCount }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Departments</p>
                <h3 class="text-3xl font-extrabold text-[#315EAA] mb-0">{{ $deptCount }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Pending Leave</p>
                <h3 class="text-3xl font-extrabold text-amber-600 mb-0">{{ $pendingLeave }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Payroll Periods</p>
                <h3 class="text-3xl font-extrabold text-[#168F8A] mb-0">{{ $payrollCount }}</h3>
            </div>
        </div>
    </div>
</x-app-layout>
