@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h1 class="visually-hidden">Parent Dashboard</h1>
    <h2 class="mt-4">Parent Dashboard</h2>

    <!-- Summary Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h3 class="card-title h6">Children</h3>
                    <p class="h3 mb-0">{{ count($linkedStudents) }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h3 class="card-title h6">Unpaid Fees</h3>
                    <p class="h3 mb-0">{{ number_format($totalUnpaid, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-dark">
                <div class="card-body">
                    <h3 class="card-title h6">Announcements</h3>
                    <p class="h3 mb-0">{{ count($announcements) }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <h3 class="card-title h6">Messages</h3>
                    <p class="h3 mb-0">{{ $unreadMessageCount }}</p>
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
                <a href="{{ route('parent.child', $student->id) }}" class="list-group-item list-group-item-action">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1">{{ $student->full_name }}</h5>
                        <small>{{ $student->student_number }}</small>
                    </div>
                    <p class="mb-1">{{ optional($student->attendances)->where('status', 'present')->count() ?? 0 }} present / {{ optional($student->attendances)->where('status', 'absent')->count() ?? 0 }} absent</p>
                </a>
                @endforeach
                @if (count($linkedStudents) == 0)
                <p class="text-muted">No children linked to your account.</p>
                @endif
            </div>
        </div>

        <!-- Action Cards -->
        <div class="col-lg-6">
            <h4 class="mt-3">Quick Actions</h4>
            <div class="row">
                <div class="col-6">
                    <a href="{{ route('parent.fees') }}" class="btn btn-link text-primary stretched-link">View Fees</a>
                </div>
                <div class="col-6">
                    <a href="{{ route('parent.messages') }}" class="btn btn-link text-primary stretched-link">Messages</a>
                </div>
                <div class="col-6">
                    <a href="{{ route('parent.leave-requests') }}" class="btn btn-link text-primary stretched-link">Leave Requests</a>
                </div>
                <div class="col-6">
                    <a href="{{ route('parent.messages') . '?type=sent' }}" class="btn btn-link text-primary stretched-link">Send Message</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection