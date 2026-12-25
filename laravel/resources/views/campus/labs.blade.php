<x-app-layout title="Lab booking">
    <section class="ac-hero">
        <div class="ac-eyebrow"><i></i>Campus labs · Pakistan time</div>
        <h2>{{ $student ? 'Reserve a' : 'Manage lab' }} <em>{{ $student ? 'seat' : 'sessions' }}</em></h2>
        <p>Bookings and cancellations close at the start of the session. Overlapping reservations are unavailable.</p>
    </section>
    @unless($student)
        <form class="ac-panel ac-form ac-grid" method="post" action="{{ route('campus.slots.store') }}">
            @csrf
            <label>Lab name<input name="room" maxlength="80" required value="{{ old('room') }}"></label>
            <label>Seats<input type="number" name="capacity" min="1" max="500" required value="{{ old('capacity') }}"></label>
            <label>Start (PKT)<input name="starts_at" type="datetime-local" required value="{{ old('starts_at') }}"></label>
            <label>End (PKT)<input name="ends_at" type="datetime-local" required value="{{ old('ends_at') }}"></label>
            <button>Publish session</button>
        </form>
    @endunless
    <div class="ac-panels">
        @forelse($slots as $slot)
            @php
                $people = $bookings->get($slot->id, collect());
                $booked = $student && $people->contains('student_id',$student->id);
                $start = \Carbon\CarbonImmutable::parse($slot->starts_at,'UTC')->setTimezone('Asia/Karachi');
                $end = \Carbon\CarbonImmutable::parse($slot->ends_at,'UTC')->setTimezone('Asia/Karachi');
            @endphp
            <article class="ac-panel">
                <h2>{{ $slot->room }}</h2>
                <p>{{ $start->format('D, d M Y · g:i A') }} – {{ $end->format($end->isSameDay($start) ? 'g:i A' : 'd M g:i A') }}</p>
                <progress aria-label="Booked seats" value="{{ $people->count() }}" max="{{ $slot->capacity }}"></progress>
                <div class="ac-line"><b>{{ $people->count() }} / {{ $slot->capacity }} seats booked</b>
                    <span>{{ $slot->cancelled ? 'Cancelled' : ($start->isPast() ? 'In progress' : ($booked ? 'Reserved' : ($people->count() >= $slot->capacity ? 'Full' : 'Open'))) }}</span>
                </div>
                @if(!$student && $people->isNotEmpty())
                    <details><summary>View roster</summary>
                        @foreach($people as $person)<p>{{ $person->full_name }} · {{ $person->student_number }}</p>@endforeach
                    </details>
                @endif
                @if(!$slot->cancelled && $start->isFuture())
                    @if(!$student || $booked)
                        <form method="post" class="ac-form" action="{{ route('campus.cancel',$slot->id) }}" @unless($student) onsubmit="return confirm('Cancel this session for all students?')" @endunless>
                            @csrf @method('DELETE')
                            <button class="ac-secondary">{{ $student ? 'Cancel reservation' : 'Cancel session' }}</button>
                        </form>
                    @elseif($people->count() < $slot->capacity)
                        <form method="post" class="ac-form" action="{{ route('campus.book',$slot->id) }}">@csrf<button>Reserve seat</button></form>
                    @endif
                @endif
            </article>
        @empty <p class="ac-note">No upcoming sessions.</p> @endforelse
    </div>
    {{ $slots->links('pagination::simple-bootstrap-5') }}
</x-app-layout>
