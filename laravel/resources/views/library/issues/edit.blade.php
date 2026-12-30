@extends('layouts.app')
@section('title', 'Library Loan Details')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Library Loan</h2>
        <a href="{{ route('library.issues.index') }}" class="btn btn-outline-secondary btn-sm">Back to Loans</a>
    </div>
    <div class="card border-0 shadow-sm" style="max-width:600px;">
        <div class="card-body space-y-3">
            <dl class="row mb-3 small">
                <dt class="col-4 text-muted">Copy Code</dt><dd class="col-8 fw-semibold">{{ $issue->copy?->copy_code ?? 'Unavailable' }}</dd>
                <dt class="col-4 text-muted">Member</dt><dd class="col-8">{{ $issue->member?->full_name ?? 'Unavailable' }}</dd>
                <dt class="col-4 text-muted">Issued By</dt><dd class="col-8">{{ $issue->issuedBy?->full_name ?? 'Unavailable' }}</dd>
                <dt class="col-4 text-muted">Status</dt><dd class="col-8"><span class="badge bg-{{ $issue->status === 'active' ? 'warning' : 'success' }}">{{ ucfirst($issue->status) }}</span></dd>
            </dl>
            @if($issue->status === 'active')
                <form method="POST" action="{{ route('library.issues.update', $issue->id) }}" class="mb-3">
                    @csrf @method('PUT')
                    <label for="due-date" class="form-label small fw-semibold">Renew due date</label>
                    <div class="d-flex gap-2">
                        <input id="due-date" type="date" name="due_date" min="{{ today()->toDateString() }}" value="{{ old('due_date', $issue->due_date?->toDateString()) }}" class="form-control" required>
                        <button class="btn btn-primary" type="submit">Renew</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('library.issues.return', $issue->id) }}">@csrf<button type="submit" class="btn btn-outline-success">Mark Returned</button></form>
            @else
                <p class="text-muted small mb-0">Closed records cannot be modified.</p>
            @endif
        </div>
    </div>
</div>
@endsection
