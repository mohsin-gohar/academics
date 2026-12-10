<x-app-layout title="Student Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Student Dashboard</h2>
            <p class="text-gray-600">My academic records and progress.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">My Attendance</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">—%</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">My Grade Average</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">—</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Pending Assignments</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
        </div>
    </div>
</x-app-layout>
