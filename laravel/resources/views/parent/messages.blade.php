@extends('layouts.app')
@section('title', 'Messages')

@section('content')
<div class="container-fluid">
    <h2 class="mt-2 mb-3">Messages</h2>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Message Campus Staff</h5>
            <form method="POST" action="{{ route('parent.messages.send') }}" class="row g-3">
                @csrf
                <input type="hidden" name="receiver_type" value="school_contact">
                <div class="col-md-6">
                    <label for="receiver-id" class="form-label small fw-semibold">Recipient *</label>
                    <select id="receiver-id" name="receiver_id" class="form-select" required>
                        <option value="">Select recipient</option>
                        @foreach($recipients as $recipient)
                            <option value="{{ $recipient->id }}" @selected((string) old('receiver_id') === (string) $recipient->id)>{{ $recipient->full_name }} ({{ ucwords(str_replace('_', ' ', $recipient->role)) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="message-subject" class="form-label small fw-semibold">Subject *</label>
                    <input id="message-subject" name="subject" class="form-control" maxlength="200" value="{{ old('subject') }}" required>
                </div>
                <div class="col-12">
                    <label for="message-content" class="form-label small fw-semibold">Message *</label>
                    <textarea id="message-content" name="message" class="form-control" rows="3" maxlength="5000" required>{{ old('message') }}</textarea>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Send Message</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group">
                @foreach(['all' => 'All', 'received' => 'Received', 'sent' => 'Sent'] as $tKey => $tLabel)
                    <a href="{{ route('parent.messages', ['type' => $tKey]) }}" class="btn {{ $messageType === $tKey ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $tLabel }}</a>
                @endforeach
            </div>
            <span class="small text-muted">{{ count($messages) }} message(s)</span>
        </div>
        <div class="card-body">
            @if (count($messages) === 0)
                <p class="text-muted mb-0 text-center py-4">No messages found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Message</th><th>Date</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $message)
                            <tr>
                                <td><strong>{{ $message->subject }}</strong><br><span class="small text-muted">{{ $message->content }}</span></td>
                                <td class="small text-nowrap">{{ optional($message->created_at)->format('M d, Y') }}</td>
                                <td><span class="badge bg-{{ $message->read_status ? 'success' : 'info' }}">{{ $message->read_status ? 'Read' : 'Unread' }}</span></td>
                                <td>
                                    @if(! $message->read_status && (int) $message->receiver_id === (int) auth()->id())
                                        <form method="POST" action="{{ route('parent.messages.read', $message->id) }}">@csrf<button class="btn btn-sm btn-outline-primary">Mark Read</button></form>
                                    @else
                                        —
                                    @endif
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
