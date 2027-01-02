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
                <dt class="col-4 text-muted">Status</dt><dd class="col-8"><span class="badge bg-{{ match($issue->status) { 'active' => 'warning', 'returned' => 'success', 'lost' => 'danger', default => 'secondary' } }}">{{ ucfirst($issue->status) }}</span></dd>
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
                <form id="close-as-lost" method="POST" action="{{ route('library.issues.lost', $issue->id) }}" class="mt-3 p-3 border border-danger rounded">
                    @csrf
                    <h3 class="h6">Close as lost</h3>
                    <p class="small">Use only when the physical copy is missing. This closes the loan without recording a return and removes the copy from available inventory. Existing fines are unchanged.</p>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="confirm_lost" id="confirm-lost" value="1" required>
                        <label class="form-check-label" for="confirm-lost">I confirm this copy is missing.</label>
                    </div>
                    @error('confirm_lost')<p class="text-danger small">{{ $message }}</p>@enderror
                    <button type="submit" class="btn btn-outline-danger">Close as lost</button>
                </form>
            @else
                <p class="text-muted small mb-0">Closed records cannot be modified.</p>
            @endif
        </div>
    </div>
</div>
@endsection
