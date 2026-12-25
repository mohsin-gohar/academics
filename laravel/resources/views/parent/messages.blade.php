@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Messages</h2>

    @if ($recipients->isNotEmpty())
    <form method="post" action="{{ route('parent.messages.send') }}" class="card p-3 mb-3 gap-2">
        @csrf
        <label>Recipient <select class="form-select" name="receiver_id" required>
            @foreach ($recipients as $person)
                <option value="{{ $person->id }}">{{ $person->full_name }} ({{ $person->role }})</option>
            @endforeach
        </select></label>
        <label>Subject <input class="form-control" name="subject" required maxlength="200"></label>
        <label>Message <textarea class="form-control" name="message" required></textarea></label>
        <button class="btn btn-primary">Send message</button>
    </form>
    @endif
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
                                <td><strong>{{ $message->subject }}</strong><br>{{ $message->content }}</td>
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
