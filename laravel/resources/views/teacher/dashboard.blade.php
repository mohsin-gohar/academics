<x-app-layout title="Teacher Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Teacher Dashboard</h2>
            <p class="text-gray-600">Assigned classes, subjects and timetable.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">My Classes</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">My Subjects</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Pending Assignments</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
        </div>
    </div>
</x-app-layout>
