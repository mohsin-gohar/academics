<x-app-layout title="Finance Desk">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Finance Desk</h2>
            <p class="text-gray-600">Record payments and monitor outstanding fees.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Outstanding</p>
                <h3 class="text-2xl font-bold text-red-600 mt-1">PKR {{ number_format($kpi['unpaid'] ?? 0, 2) }}</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Collected</p>
                <h3 class="text-2xl font-bold text-green-600 mt-1">PKR {{ number_format($kpi['collected'] ?? 0, 2) }}</h3>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
                <p class="text-sm text-gray-500">Overdue Invoices</p>
                <h3 class="text-2xl font-bold text-amber-600 mt-1">{{ $kpi['overdue'] ?? 0 }}</h3>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Record Payment</h3>
            <form method="POST" action="{{ route('accountant.payment.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="request_id" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <label>Payment date <input name="payment_date" type="date" required max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}"></label>
                <label>Reference <input name="reference" maxlength="100"></label>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Invoice</label>
                        <select name="invoice_id" class="mt-1 block w-full rounded-md border-gray-300">
                            @foreach ($openInvoices ?? [] as $inv)
                                <option value="{{ $inv->id }}">{{ $inv->invoice_number }} - {{ $inv->student->full_name }} (PKR {{ number_format($inv->balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Amount</label>
                        <input type="number" name="amount" step="0.01" min="0.01" class="mt-1 block w-full rounded-md border-gray-300" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Method</label>
                        <select name="method" class="mt-1 block w-full rounded-md border-gray-300">
                            <option value="cash">Cash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <button class="mt-8 flex items-center justify-center px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">Record</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
