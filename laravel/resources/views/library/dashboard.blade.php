@php
    $sid = Auth::user()->school_id;
    $titles = \App\Models\LibraryBook::where('school_id', $sid)->count();
    $available = \App\Models\LibraryCopy::where('school_id', $sid)->where('status', 'available')->count();
    $issued = \App\Models\LibraryIssue::where('school_id', $sid)->where('status', 'active')->count();
    $overdue = \App\Models\LibraryIssue::where('school_id', $sid)->where('status', 'active')->whereDate('due_date', '<', now()->toDateString())->count();
@endphp
<x-app-layout title="Library">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B]">Library & Circulation</h2>
                <p class="text-sm text-[#667085] mb-0">Book catalogue, available copies, and active student/faculty borrowings.</p>
            </div>
            <a href="{{ route('library.issues.index') }}" class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#14243B] text-white">Manage Book Issues</a>
        </div>

        <x-dashboard-insights :insights="$insights" />

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Book Titles</p>
                <h3 class="text-3xl font-extrabold text-[#14243B] mb-0">{{ $titles }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Available Copies</p>
                <h3 class="text-3xl font-extrabold text-[#168F8A] mb-0">{{ $available }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Active Loans</p>
                <h3 class="text-3xl font-extrabold text-[#315EAA] mb-0">{{ $issued }}</h3>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-[#E5E8ED]">
                <p class="text-xs font-semibold uppercase text-[#667085] mb-1">Overdue</p>
                <h3 class="text-3xl font-extrabold text-red-600 mb-0">{{ $overdue }}</h3>
            </div>
        </div>
    </div>
</x-app-layout>
