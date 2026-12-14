@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Messages</h2>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">New Message</h5></div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($staffDirectory->isEmpty())
                <p class="text-muted mb-0">No other active users in your school yet.</p>
            @else
            <form method="POST" action="{{ route('messaging.send') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">To</label>
                        <select name="receiver_id" class="form-select" required>
                            <option value="">— Select recipient —</option>
                            @foreach ($staffDirectory as $recipient)
                                <option value="{{ $recipient->id }}" @selected(old('receiver_id') == $recipient->id)>
                                    {{ $recipient->full_name }} ({{ ucfirst($recipient->role) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Subject</label>
                        <input type="text" name="subject" class="form-control" maxlength="200" required value="{{ old('subject') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Message</label>
                        <textarea name="message" class="form-control" rows="3" maxlength="5000" required>{{ old('message') }}</textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i> Send Message
                        </button>
                    </div>
                </div>
            </form>
            @endif
        </div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $messageType === 'all' ? 'active' : '' }}" href="{{ route('messaging.index') }}">All</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $messageType === 'received' ? 'active' : '' }}" href="{{ route('messaging.index', ['type' => 'received']) }}">Inbox</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $messageType === 'sent' ? 'active' : '' }}" href="{{ route('messaging.index', ['type' => 'sent']) }}">Sent</a>
        </li>
    </ul>

    <div class="card mb-4">
        <div class="card-body">
            @if ($messages->isEmpty())
                <p class="text-muted mb-0">No messages found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>From / To</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $message)
                            <tr>
                                <td>
                                    @if ((int) $message->sender_id === (int) auth()->id())
                                        To: {{ optional($message->receiver)->full_name }}
                                    @else
                                        From: {{ optional($message->sender)->full_name }}
                                    @endif
                                </td>
                                <td>
                                    @if ($message->subject)
                                        <strong>{{ $message->subject }}</strong><br>
                                    @endif
                                    {{ \Illuminate\Support\Str::limit($message->content, 120) }}
                                </td>
                                <td>{{ optional($message->created_at)->format('M d, Y') }}</td>
                                <td>
                                    <span class="badge bg-{{ $message->read_status ? 'success' : 'info' }}">
                                        {{ $message->read_status ? 'Read' : 'Unread' }}
                                    </span>
                                </td>
                                <td>
                                    @if ((int) $message->receiver_id === (int) auth()->id() && ! $message->read_status)
                                    <form method="POST" action="{{ route('messaging.mark-read', $message->id) }}" class="inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary">Mark Read</button>
                                    </form>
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
