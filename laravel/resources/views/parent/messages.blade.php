@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Messages</h2>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h6 class="text-muted mb-1">Total Messages</h6>
            <h3 class="fw-bold mb-0">{{ count($messages) }}</h3>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @if (count($messages) === 0)
                <p class="text-muted mb-0">No messages found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Message</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $message)
                            <tr>
                                <td>
                                    @if ($message->subject)
                                        <strong>{{ $message->subject }}</strong><br>
                                    @endif
                                    {{ $message->content }}
                                </td>
                                <td><span class="badge bg-secondary">{{ $message->type ?? 'General' }}</span></td>
                                <td>{{ optional($message->created_at)->format('M d, Y') }}</td>
                                <td>
                                    <span class="badge bg-{{ $message->read_status ? 'success' : 'info' }}">
                                        {{ $message->read_status ? 'Read' : 'Unread' }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
