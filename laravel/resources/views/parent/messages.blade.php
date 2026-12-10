@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Messages</h2>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Message Count</h5>
                    <p>Total Messages: {{ count($messages) }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="btn-group btn-group-sm" role="tablist">
                <button type="button" class="btn {{ $messageType === 'all' ? 'active' : '' }}" data-bs-toggle="tab" href="#all-messages">All</button>
                <button type="button" class="btn {{ $messageType === 'sent' ? 'active' : '' }}" data-bs-toggle="tab" href="#sent-messages">Sent</button>
                <button type="button" class="btn {{ $messageType === 'received' ? 'active' : '' }}" data-bs-toggle="tab" href="#received-messages">Received</button>
            </div>
        </div>
    </div>

    <div class="tab-content">
        <!-- All Messages -->
        <div class="tab-pane fade show active" id="all-messages">
            @if (empty($messages))
            <p>No messages found.</p>
            @else
            <div class="table-responsive">
                <table class="table table-hover small">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>From/To</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($messages as $message)
                        <tr>
                            <td>{{ $message->subject }}</td>
                            <td>{{ $message->sender_type == 'parent' ? 'Sent to' : 'Received from' }} {{ $message->sender_type }}</td>
                            <td>{{ $message->created_at->format('M d, Y') }}</td>
                            <td><span class="badge bg-info">Unread</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        <!-- Sent Messages -->
        <div class="tab-pane fade" id="sent-messages">
            @if (empty($messages))
            <p>No sent messages.</p>
            @else
            <div class="table-responsive">
                <table class="table table-hover small">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>To</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($messages as $message)
                        {{$senderType = $message->sender_type; $senderId = $message->sender_id;}}
                        @if ($senderType === 'parent')
                        <tr>
                            <td>{{ $message->subject }}</td>
                            <td>Student: {{ optional(App\Models\Student::where('user_id', $senderId)->value('full_name')) }}</td>
                            <td>{{ $message->created_at->format('M d, Y') }}</td>
                        </tr>
                        @endif}
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        <!-- Received Messages -->
        <div class="tab-pane fade" id="received-messages">
            @if (empty($messages))
            <p>No received messages.</p>
            @else
            <div class="table-responsive">
                <table class="table table-hover small">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>From</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($messages as $message)
                        {{$senderType = $message->sender_type; $senderId = $message->sender_id;}}
                        @if ($senderType !== 'parent')
                        <tr>
                            <td>{{ $message->subject }}</td>
                            <td>{{ optional(App\Models\User::where('id', $senderId)->value('full_name')) }}</td>
                            <td>{{ $message->created_at->format('M d, Y') }}</td>
                        </tr>
                        @endif}
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection