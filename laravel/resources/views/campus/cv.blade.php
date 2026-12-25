<article class="ac-panel ac-cv">
    <h2>{{ $record['name'] }}</h2>
    <p>{{ $record['email'] }}</p>
    @foreach(['summary','education','skills','projects'] as $key)
        @if(!empty($record[$key]))
            <h3 class="ac-title">{{ ucfirst($key) }}</h3>
            <p class="ac-copy">{{ $record[$key] }}</p>
        @endif
    @endforeach
</article>