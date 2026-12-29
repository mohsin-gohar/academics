@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Announcements</h2>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Announcements</h5>
            <a href="{{ route('school-admin.announcements.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> Post Announcement
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Target Audience</th>
                            <th>Priority</th>
                            <th>Created By</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($announcements as $index => $announcement)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $announcement->title }}</td>
                            <td>
                                <span class="badge bg-{{ match($announcement->target_roles) { 'all' => 'info', 'student' => 'success', 'parent' => 'warning', 'teacher' => 'danger', default => 'secondary' } }}">
                                    {{ ucfirst($announcement->target_roles) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ match(strtolower((string)$announcement->priority)) { 'low' => 'secondary', 'normal' => 'info', 'high' => 'warning', 'urgent' => 'danger', default => 'info' } }}">
                                    {{ $announcement->priority }}
                                </span>
                            </td>
                            <td>{{ $announcement->createdBy ? $announcement->createdBy->full_name : '—' }}</td>
                            <td>{{ $announcement->created_at ? $announcement->created_at->format('M d, Y') : '—' }}</td>
                            <td>
                                @if ($announcement->is_active)
                                <div>{{ $announcement->is_public ? 'Public' : 'Internal' }}</div>
                                @if($announcement->target_roles === 'all')
                                    <form method="POST" action="{{ route('school-admin.announcements.visibility',$announcement->id) }}">@csrf<input type="hidden" name="is_public" value="{{ $announcement->is_public ? 0 : 1 }}"><button class="btn btn-sm btn-outline-primary">{{ $announcement->is_public ? 'Make internal' : 'Publish publicly (no private data)' }}</button></form>
                                @endif
                                <form method="POST" action="{{ route('school-admin.announcements.archive', $announcement->id) }}">@csrf <button type="submit" class="btn btn-sm btn-outline-secondary">Archive active announcement</button></form>
                                @else
                                <span class="badge bg-secondary">Archived</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection