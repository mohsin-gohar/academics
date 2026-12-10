<x-app-layout title="Library">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Library</h2>
            <p class="text-gray-600">Catalogue, circulation and fines.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Book Titles</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Available Copies</p>
                <h3 class="text-2xl font-bold text-green-600 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Issued</p>
                <h3 class="text-2xl font-bold text-amber-600 mt-1">0</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Overdue</p>
                <h3 class="text-2xl font-bold text-red-600 mt-1">0</h3>
            </div>
        </div>
    </div>
</x-app-layout>
