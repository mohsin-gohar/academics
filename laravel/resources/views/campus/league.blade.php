<x-app-layout title="Badge league">
    <section class="ac-hero">
        <div class="ac-eyebrow"><i></i>School league · {{ $month->format('F Y') }}</div>
        <h2>{{ $me ? 'My' : 'Campus' }} <em>achievements</em></h2>
        <p>Two points per attended day including late arrivals. Ten points for each assessment graded at 80% or higher. Updated from school records each month.</p>
        <nav>
            <a href="{{ route('campus.league',['month'=>$month->subMonth()->format('Y-m')]) }}">← Previous month</a>
            @if($month->addMonth() <= $now)
                <a href="{{ route('campus.league',['month'=>$month->addMonth()->format('Y-m')]) }}">Next month →</a>
                <a href="{{ route('campus.league') }}">This month</a>
            @endif
        </nav>
    </section>
    <div class="ac-metrics">
        @foreach($awards as [$name,$description,$icon,$value,$goal])
            <div class="ac-stat">
                <span><i class="fas fa-{{ $icon }}"></i>{{ $me ? ($value >= $goal ? 'Earned' : 'In progress') : 'Badge' }}</span>
                <h2 class="ac-title">{{ $name }}</h2><small>{{ $description }}</small>
                @if($me)<progress aria-label="{{ $name }}" value="{{ min($value,$goal) }}" max="{{ $goal }}"></progress>
                <small>{{ min($value,$goal) }} / {{ $goal }}</small>@endif
            </div>
        @endforeach
    </div>
    <section class="ac-panel">
        <h2>Leaderboard · Top 10</h2>
        @if($me)<p>Your score <b>{{ $me->points }} pts</b> · {{ $me->points ? 'Rank #'.$me->place : 'Unranked' }}</p>@endif
        @forelse($leaders as $leader)
            <div class="ac-line">
                <b>#{{ $leader->place }} · {{ !$me ? $leader->full_name : ($me->id == $leader->id ? 'You' : 'Scholar '.strtoupper(substr(hash_hmac('sha256',$month->format('Y-m').'-'.$leader->id,config('app.key')),0,6))) }}</b>
                <span>{{ $leader->points }} pts</span>
            </div>
        @empty
            <p>No points recorded this month.</p>
        @endforelse
    </section>
</x-app-layout>
