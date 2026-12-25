<x-app-layout title="Student Portal">
    @if (!$student)
        <p class="ac-note">Your student record is not linked yet. Contact the school office to see marks, attendance and fees.</p>
    @endif
    <div class="ac-metrics">
        @foreach ([
            ['Attendance', $rate === null ? '—' : $rate.'%', 'calendar-check', 'attendance', $present.' of '.$total.' days'],
            ['Average score', $average === null ? '—' : $average.'%', 'chart-line', 'results', 'Weighted by total marks'],
            ['Open tasks', $pending, 'list-check', 'tasks', 'View assignments'],
            ['Fees due', $balance === null ? '—' : 'PKR '.number_format($balance, 2), 'wallet', 'fees', 'View invoices']
        ] as [$label, $value, $icon, $target, $caption])
            <a href="#{{ $target }}" class="ac-stat">
                <span><i class="fas fa-{{ $icon }}"></i> {{ $label }}</span>
                <strong>{{ $value }}</strong><small>{{ $caption }} ↘</small>
            </a>
        @endforeach
    </div>
    <div class="ac-panels">
        <section id="attendance" class="ac-panel">
            <h2>Attendance</h2>
            <div class="ac-progress">
                <strong style="--rate:{{ $rate ?? 0 }}%">{{ $rate === null ? '—' : $rate.'%' }}</strong>
                <div><b>{{ $present }} days attended</b><small>Includes late arrivals</small></div>
            </div>
            <div class="ac-days">
                @foreach ($attendance->reverse() as $day)
                    <div><small>{{ $day->attendance_date->format('M j') }}</small><b class="day-{{ $day->status }}">{{ ucfirst($day->status) }}</b></div>
                @endforeach
            </div>
        </section>
        <section id="results" class="ac-panel">
            <h2>Exams & results</h2>
            @forelse ($scores as $score)
                <div class="ac-line"><b>{{ $score->title }}</b><span>{{ $score->marks_obtained }} / {{ $score->max_marks }}</span></div>
            @empty <p>No marks recorded yet.</p> @endforelse
        </section>
        <section id="tasks" class="ac-panel">
            <h2>Assignments & deadlines</h2>
            @foreach ($upcoming as $item)
                <div class="ac-line"><div><b>{{ $item->title }}</b><small>{{ ucfirst($item->assessment_type) }}</small></div><span>{{ $item->due_date->format('d M Y') }}</span></div>
            @endforeach
            @foreach ($tasks as $task)
                <div class="ac-line"><div><b>{{ $task->title }}</b><small>{{ $task->priority }} priority · {{ $task->due_date?->format('d M Y') ?? 'No deadline' }}</small></div><span>{{ $task->status }}</span></div>
            @endforeach
            @if ($tasks->isEmpty() && $upcoming->isEmpty()) <p>No assignments or deadlines yet.</p> @endif
        </section>
        <section id="fees" class="ac-panel">
            <h2>Fees & payments</h2>
            @forelse ($invoices as $bill)
                <details><summary>{{ $bill->invoice_number }} · {{ ucfirst($bill->status) }}</summary>
                    <p>{{ $bill->title }} · Due {{ $bill->due_date?->format('d M Y') }}</p>
                    <div class="ac-line">Invoiced <b>PKR {{ number_format($bill->amount, 2) }}</b></div>
                    <div class="ac-line">Received <b>PKR {{ number_format($bill->payments_sum_amount ?? 0, 2) }}</b></div>
                    <div class="ac-line">Balance <b>PKR {{ number_format($bill->balance, 2) }}</b></div>
                </details>
            @empty <p>No invoices yet.</p> @endforelse
        </section>
        <section id="events" class="ac-panel">
            <h2>Campus calendar</h2>
            @forelse ($events as $event)
                <div class="ac-line"><b>{{ $event->title }}</b><span>{{ $event->event_date->format('d M Y') }}</span></div>
            @empty <p>No upcoming events.</p> @endforelse
        </section>
        <section class="ac-panel">
            <h2>Student details</h2>
            <div class="ac-line">Student ID <b>{{ $student?->student_number ?? 'Not linked' }}</b></div>
            <div class="ac-line">School <b>{{ $user->school?->school_name }}</b></div>
            <a class="ac-link" href="{{ route('profile.edit') }}">Manage profile →</a>
        </section>
    </div>
</x-app-layout>
