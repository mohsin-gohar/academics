<x-app-layout title="Contact inbox">
    <h2 class="text-2xl font-bold">Contact inbox</h2>
    <p>Saved inquiries for your school or platform inbox. This does not send replies.</p>
    @forelse($messages as $message)
    <section class="bg-white rounded-lg p-4 my-3">
        <h3 class="font-bold">{{ $message->subject }}</h3>
        <p>{{ $message->name }} · {{ $message->email }} · {{ $message->created_at }} · {{ $message->status }}</p>
        <p class="whitespace-pre-wrap">{{ $message->message }}</p>
        @if($message->status==='new')<form method="POST" action="{{ route('contact-inbox.handled',$message->id) }}">@csrf<button class="btn btn-primary">Mark handled</button></form>@endif
    </section>
    @empty<p>No inquiries.</p>@endforelse
    {{ $messages->links() }}
</x-app-layout>
