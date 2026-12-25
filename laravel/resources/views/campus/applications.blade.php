<x-app-layout title="Job applications">
    <section class="ac-hero">
        <div class="ac-eyebrow">{{ $job->company }}</div>
        <h2>{{ $job->title }}</h2>
        <nav><a href="{{ route('campus.careers') }}">← Job board</a></nav>
    </section>
    @forelse($entries as $entry)
        <details class="ac-panel">
            @php($record = json_decode($entry->snapshot,true))
            <summary>{{ $record['name'] }} · {{ $entry->status }}</summary>
            @include('campus.cv',['record'=>$record])
            <form class="ac-form" action="{{ route('campus.review',$entry->id) }}" method="post">
                @csrf @method('PATCH')
                <label>Application status
                    <select name="status">
                        @foreach(['Submitted','Shortlisted','Selected','Declined'] as $choice)
                            <option @selected($entry->status === $choice)>{{ $choice }}</option>
                        @endforeach
                    </select>
                </label>
                <button>Update status</button>
            </form>
        </details>
    @empty <p>No applications yet.</p> @endforelse
    {{ $entries->links('pagination::simple-bootstrap-5') }}
</x-app-layout>