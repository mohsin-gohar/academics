@extends('layouts.app')
@section('title', 'Transport Allocations')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Transport Allocations</h2>
        <div class="d-flex flex-wrap gap-2">
            <form method="GET" class="d-flex gap-2">
                <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                    @foreach(['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $k => $lbl)
                        <option value="{{ $k }}" @selected(($status ?? 'all') === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('transport.allocations.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i> Add Allocation</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Student</th><th>Route</th><th>Stop</th><th>Academic Session</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($allocations as $allocation)
                        <tr>
                            <td>{{ $allocations->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $allocation->student?->full_name ?? 'Unavailable' }}</td>
                            <td>{{ $allocation->route?->route_name ?? 'Unavailable' }}</td>
                            <td>{{ $allocation->stop?->stop_name ?? 'Unavailable' }}</td>
                            <td>{{ $allocation->academic_session }}</td>
                            <td><span class="badge bg-{{ $allocation->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($allocation->status) }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('transport.allocations.edit', $allocation->id) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i> Edit</a>
                                @if($allocation->status === 'active')
                                <form action="{{ route('transport.allocations.destroy', $allocation->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Deactivate this allocation?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-ban"></i> Deactivate</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No transport allocations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $allocations->links() }}</div>
        </div>
    </div>
</div>
@endsection
