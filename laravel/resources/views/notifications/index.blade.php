@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Notifications</h2>

    @if ($notifications->isEmpty())
    <div class="alert alert-info">
        No new notifications.
    </div>
    @else
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Notifications</h5>
            <small>{{ $notifications->total() }} total</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notifications as $index => $notification)
                        <tr>
                            <td>{{ $notifications->firstItem() + $loop->index }}</td>
                            <td>
                                @if($notification->title)
                                    <strong>{{ $notification->title }}</strong><br>
                                @endif
                                <div class="text-break" style="white-space: pre-wrap">{{ $notification->message }}</div>
                            </td>
                            <td>{{ $notification->created_at->format('M d, Y H:i') }}</td>
                            <td>
                                @if ($notification->is_read)
                                    <span class="badge bg-success">Read</span>
                                @else
                                    <span class="badge bg-primary">Unread</span>
                                @endif
                            </td>
                            <td>
                                @if ($notification->is_read)
                                <form method="POST" action="{{ route('notifications.mark-unread', $notification->id) }}">@csrf<button class="btn btn-sm btn-outline-primary">Mark Unread</button></form>
                                @else
                                <form method="POST" action="{{ route('notifications.mark-read', $notification->id) }}">@csrf<button class="btn btn-sm btn-outline-success">Mark Read</button></form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">
        <form method="POST" action="{{ route('notifications.mark-all-read') }}">@csrf<button class="btn btn-sm btn-outline-primary">Mark All as Read</button></form>
    </div>
    @endif
    {{ $notifications->links() }}
</div>
@endsection