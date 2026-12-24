@extends('layouts.app')
@section('content')
<div class="container-fluid py-3">
    <h2>Library loan</h2>
    <p>Copy: {{ $issue->copy?->copy_code ?? 'Unavailable' }}</p>
    <p>Member: {{ $issue->member?->full_name ?? 'Unavailable' }}</p>
    <p>Issued by: {{ $issue->issuedBy?->full_name ?? 'Unavailable' }}</p>
    <p>Status: {{ ucfirst($issue->status) }}</p>
    @if($issue->status === 'active')
        <form method="POST" action="{{ route('library.issues.update', $issue->id) }}">
            @csrf @method('PUT')
            <label for="due-date">Renew due date</label>
            <input id="due-date" type="date" name="due_date" min="{{ today()->toDateString() }}" value="{{ $issue->due_date?->toDateString() }}" class="form-control" required>
            <button class="btn btn-primary mt-2" type="submit">Renew</button>
        </form>
        <form method="POST" action="{{ route('library.issues.return', $issue->id) }}" class="mt-3">@csrf<button type="submit" class="btn btn-outline-primary">Return book</button></form>
    @else
        <p>Closed records cannot be rewritten.</p>
    @endif
    <a href="{{ route('library.issues.index') }}">Back to loans</a>
</div>
@endsection
