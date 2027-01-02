@extends('layouts.app')
@section('title', 'Library Circulation')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Library Book Issues</h2>
        <div class="d-flex flex-wrap gap-2">
            <form method="GET" class="d-flex gap-2">
                <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                    @foreach(['all' => 'All Loans', 'active' => 'Active', 'overdue' => 'Overdue', 'returned' => 'Returned', 'lost' => 'Lost'] as $k => $lbl)
                        <option value="{{ $k }}" @selected(($status ?? 'all') === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('library.issues.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i> Issue Book</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Book</th><th>Member</th><th>Issued By</th><th>Issued</th><th>Due</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($issues as $issue)
                        <tr>
                            <td>{{ $issues->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $issue->copy?->book?->title ?? 'Unavailable' }}</td>
                            <td>{{ $issue->member?->full_name ?? 'Unavailable' }}</td>
                            <td>{{ $issue->issuedBy?->full_name ?? 'Unavailable' }}</td>
                            <td class="small">{{ $issue->issued_at?->format('M d, Y') ?? '—' }}</td>
                            <td class="small">{{ $issue->due_date?->format('M d, Y') ?? '—' }}</td>
                            <td><span class="badge bg-{{ match($issue->status) { 'active' => 'warning', 'returned' => 'success', 'lost' => 'danger', default => 'secondary' } }}">{{ ucfirst($issue->status) }}</span></td>
                            <td class="text-nowrap">
                                @if ($issue->status === 'active')
                                <form action="{{ route('library.issues.return', $issue->id) }}" method="POST" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-success">Return</button></form>
                                <a href="{{ route('library.issues.edit', $issue->id) }}#close-as-lost" class="btn btn-sm btn-outline-danger">Close as lost</a>
                                @endif
                                <a href="{{ route('library.issues.edit', $issue->id) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No library loans match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $issues->links() }}</div>
        </div>
    </div>
</div>
@endsection
