<x-app-layout title="School Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">School Dashboard</h2>
            <p class="text-gray-600">School overview and administration.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Students</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Teachers</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Staff</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Attendance Summary</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">—%</h3>
            </div>
        </div>
    </div>
</x-app-layout>
