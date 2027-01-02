@extends('layouts.app')
@section('title', 'Parent Dashboard')

@section('content')
@php $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school); @endphp
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Parent Dashboard</h2>
    <x-dashboard-insights :insights="$insights" />

    <!-- Summary Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6 class="card-title">Children</h6>
                    <h3>{{ count($linkedStudents) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger text-white">
                <div class="card-body">
                    <h6 class="card-title">Unpaid Fees</h6>
                    <h3>{{ $currency }} {{ number_format($totalUnpaid, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h6 class="card-title">Announcements</h6>
                    <h3>{{ count($announcements) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6 class="card-title">Messages</h6>
                    <h3>{{ $unreadMessageCount }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="row">
        <!-- Children Cards -->
        <div class="col-lg-6">
            <h4 class="mt-3">Your Children</h4>
            <div class="list-group">
                @foreach ($linkedStudents as $student)
                <div class="list-group-item">
                    <a href="{{ route('parent.child', $student->id) }}" class="text-decoration-none text-dark d-block">
                        <div class="d-flex w-100 justify-content-between">
                            <h5 class="mb-1">{{ $student->full_name }}</h5>
                            <small>{{ $student->student_number }}</small>
                        </div>
                        <p class="mb-2"><small class="text-muted">Recorded daily attendance:</small><br>{{ $student->attendances->where('status', 'present')->count() }} present / {{ $student->attendances->where('status', 'late')->count() }} late / {{ $student->attendances->where('status', 'absent')->count() }} absent / {{ $student->attendances->where('status', 'excused')->count() }} excused</p>
                    </a>
                    <div class="d-flex gap-2">
                        <a href="{{ route('credentials.transcript', $student->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">Transcript</a>
                        <a href="{{ route('credentials.id-card', $student->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">ID Card</a>
                    </div>
                </div>
                @endforeach
                @if (count($linkedStudents) == 0)
                <p class="text-muted">No children linked to your account.</p>
                @endif
            </div>
        </div>

        <!-- Action Cards -->
        <div class="col-lg-6">
            <h4 class="mt-3">Quick Actions</h4>
            <div class="row g-2 mb-4">
                <div class="col-6"><a href="{{ route('parent.fees') }}" class="btn btn-outline-primary w-100">View Fees</a></div>
                <div class="col-6"><a href="{{ route('parent.messages') }}" class="btn btn-outline-primary w-100">Messages</a></div>
                <div class="col-6"><a href="{{ route('parent.leave-requests') }}" class="btn btn-outline-secondary w-100">Leave Requests</a></div>
                <div class="col-6"><a href="{{ route('parent.messages', ['type' => 'sent']) }}" class="btn btn-outline-secondary w-100">Sent Messages</a></div>
            </div>
            <h5 class="mt-3">Announcements</h5>
            <div class="list-group">
                @forelse($announcements as $ann)
                    <div class="list-group-item">
                        <div class="fw-semibold">{{ $ann->title }}</div>
                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit($ann->content, 120) }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">No active announcements.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection