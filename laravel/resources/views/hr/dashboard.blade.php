<x-app-layout title="HR Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">HR Dashboard</h2>
            <p class="text-gray-600">Employees, leave and payroll at a glance.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Employees</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Departments</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Pending Leave</p>
                <h3 class="text-2xl font-bold text-amber-600 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Open Payroll Periods</p>
                <h3 class="text-2xl font-bold text-indigo-600 mt-1">0</h3>
            </div>
        </div>
    </div>
</x-app-layout>
