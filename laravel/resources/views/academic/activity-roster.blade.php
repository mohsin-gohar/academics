<x-app-layout title="Activity roster">
    <div class="space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3"><div><h2 class="text-2xl font-bold">{{ $session->title }} — roster</h2><p class="text-sm text-slate-600">{{ $session->localTime() }} · {{ $session->resource_label }}</p></div><a href="{{ route('campus-activities.index') }}" class="btn btn-outline-primary">Back to activities</a></div>
        <div class="overflow-x-auto bg-white rounded-xl border border-slate-200 p-3">
            <table class="table"><thead><tr><th>Student</th><th>Student number</th><th>Booking state</th></tr></thead><tbody>
                @forelse($bookings as $booking)<tr><td>{{ $booking->student?->full_name }}</td><td>{{ $booking->student?->student_number }}</td><td>{{ ucfirst($booking->status) }}</td></tr>@empty<tr><td colspan="3">No bookings.</td></tr>@endforelse
            </tbody></table>
        </div>{{ $bookings->links() }}
    </div>
</x-app-layout>
