@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Library Book Issues</h2>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Book Issues</h5>
            <a href="{{ route('library.issues.create') }}" class="btn btn-primary">Issue Book</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Book</th>
                            <th>Student/Teacher</th>
                            <th>Issued By</th>
                            <th>Issued Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($issues as $index => $issue)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $issue->copy?->book?->title ?? 'Unavailable' }}</td>
                            <td>{{ $issue->member?->full_name ?? 'Unavailable' }}</td>
                            <td>{{ $issue->issuedBy?->full_name ?? 'Unavailable' }}</td>
                            <td>{{ $issue->issued_at ? $issue->issued_at->format('M d, Y') : '—' }}</td>
                            <td>{{ $issue->due_date ? $issue->due_date->format('M d, Y') : '—' }}</td>
                            <td>
                                <span class="badge bg-{{ match($issue->status) { 'active' => 'warning', 'returned' => 'success', 'lost' => 'danger', default => 'secondary' } }}">
                                    {{ ucfirst($issue->status) }}
                                </span>
                            </td>
                            <td>
                                @if ($issue->status === 'active')
                                <form action="{{ route('library.issues.return', $issue->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-arrow-circle-up"></i> Return
                                    </button>
                                </form>
                                @endif
                                <a href="{{ route('library.issues.edit', $issue->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection