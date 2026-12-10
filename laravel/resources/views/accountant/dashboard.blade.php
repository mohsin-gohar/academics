<x-app-layout title="Finance Desk">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Finance Desk</h2>
            <p class="text-gray-600">Fee collection, outstanding balances and expense tracking.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Invoiced</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">₹0.00</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Collected</p>
                <h3 class="text-2xl font-bold text-green-600 mt-1">₹0.00</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Outstanding</p>
                <h3 class="text-2xl font-bold text-red-600 mt-1">₹0.00</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Today's Collection</p>
                <h3 class="text-2xl font-bold text-indigo-600 mt-1">₹0.00</h3>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Open Invoices</h3>
            <p class="text-sm text-gray-500">No open invoices found.</p>
        </div>
    </div>
</x-app-layout>
