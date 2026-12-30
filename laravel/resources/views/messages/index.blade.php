<x-app-layout title="Messages Inbox">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B] mb-0">Messages</h2>
                <p class="text-sm text-[#667085] mb-0">Private, institution-scoped two-way messaging across staff, students, and families.</p>
            </div>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('messages.read-all') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-primary">Mark All Read ({{ $unreadCount }})</button>
                </form>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5">
                <h3 class="text-base font-bold text-[#14243B] mb-3"><i class="fas fa-pen-to-square me-1 text-[#168F8A]"></i> Compose Message</h3>
                <form method="POST" action="{{ route('messages.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="msg-recipient" class="form-label small fw-semibold">Recipient *</label>
                        <select id="msg-recipient" name="receiver_id" class="form-select" required>
                            <option value="">Choose recipient…</option>
                            @foreach($recipients as $person)
                                <option value="{{ $person->id }}" @selected(old('receiver_id') == $person->id)>{{ $person->full_name }} ({{ ucwords(str_replace('_', ' ', $person->role)) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="msg-subject" class="form-label small fw-semibold">Subject *</label>
                        <input id="msg-subject" name="subject" value="{{ old('subject') }}" maxlength="200" class="form-control" required placeholder="Brief topic">
                    </div>
                    <div>
                        <label for="msg-body" class="form-label small fw-semibold">Message *</label>
                        <textarea id="msg-body" name="content" rows="5" maxlength="5000" class="form-control" required placeholder="Write your message…">{{ old('content') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-full"><i class="fas fa-paper-plane me-1"></i> Send Message</button>
                </form>
            </section>

            <section class="lg:col-span-2 bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap gap-2">
                        @foreach(['inbox' => 'Inbox', 'unread' => 'Unread ('.$unreadCount.')', 'sent' => 'Sent'] as $key => $label)
                            <a href="{{ route('messages.index', ['box' => $key, 'q' => $q]) }}" class="btn btn-sm {{ $box === $key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                    <form method="GET" class="flex gap-2">
                        <input type="hidden" name="box" value="{{ $box }}">
                        <input name="q" value="{{ $q }}" placeholder="Search subject or text…" class="form-control form-control-sm" aria-label="Search messages">
                        <button class="btn btn-sm btn-outline-primary">Search</button>
                    </form>
                </div>

                <div class="divide-y divide-[#E5E8ED]">
                    @forelse($messages as $msg)
                        @php $isUnread = $box !== 'sent' && ! $msg->read_status; @endphp
                        <article class="py-3 {{ $isUnread ? 'bg-[#F0F7FF] -mx-3 px-3 rounded-lg' : '' }}">
                            <div class="flex flex-wrap items-start justify-between gap-2 mb-1">
                                <div>
                                    <h4 class="text-sm font-bold text-[#14243B] mb-0">
                                        @if($isUnread)<span class="inline-block w-2 h-2 rounded-full bg-[#315EAA] me-1"></span>@endif
                                        {{ $msg->subject ?: '(No subject)' }}
                                    </h4>
                                    <div class="text-xs text-[#667085]">
                                        @if($box === 'sent')
                                            To: <strong>{{ $msg->receiver?->full_name ?? 'User' }}</strong>
                                        @else
                                            From: <strong>{{ $msg->sender?->full_name ?? 'User' }}</strong>
                                        @endif
                                        &middot; {{ $msg->created_at?->format('d M Y, H:i') }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($isUnread)
                                        <form method="POST" action="{{ route('messages.read', $msg->id) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-primary">Mark Read</button>
                                        </form>
                                    @elseif($box === 'sent')
                                        <span class="badge bg-{{ $msg->read_status ? 'success' : 'secondary' }}">{{ $msg->read_status ? 'Read' : 'Sent' }}</span>
                                    @endif
                                </div>
                            </div>
                            <p class="text-sm text-[#344054] mb-0 whitespace-pre-line">{{ $msg->content }}</p>
                        </article>
                    @empty
                        <div class="py-10 text-center text-sm text-[#667085]">
                            <i class="far fa-envelope-open fa-2x mb-2 text-slate-300"></i>
                            <div>No messages in this folder.</div>
                        </div>
                    @endforelse
                </div>

                <div>{{ $messages->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
