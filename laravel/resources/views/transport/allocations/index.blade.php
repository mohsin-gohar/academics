@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Transport Allocations</h2>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h5 mb-0">Transport Allocations</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th>Route</th>
                            <th>Stop</th>
                            <th>Academic Session</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allocations as $index => $allocation)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $allocation->student->user->full_name }}</td>
                            <td>{{ $allocation->route->route_name }}</td>
                            <td>{{ $allocation->stop->stop_name }}</td>
                            <td>{{ $allocation->academic_session }}</td>
                            <td>
                                <span class="badge bg-{{ $allocation->status === 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($allocation->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('transport.allocations.edit', $allocation->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('transport.allocations.destroy', $allocation->id) }}" method="POST" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Are you sure?">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="my-4">{{ $allocations->links() }}</div>
@endsection