@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Student Tasks</h2>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Assign New Task</h5></div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($students->isEmpty())
                <p class="text-muted mb-0">No active students in your school yet.</p>
            @else
            <form method="POST" action="{{ route('tasks.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Student</label>
                        <select name="student_id" class="form-select" required>
                            <option value="">— Select student —</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>
                                    {{ $student->full_name }} ({{ $student->student_number }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" maxlength="200" required value="{{ old('title') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select" required>
                            @foreach (['Low', 'Medium', 'High', 'Urgent'] as $p)
                                <option value="{{ $p }}" @selected(old('priority', 'Medium') === $p)>{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}">
                    </div>
                    <div class="col-md-10">
                        <label class="form-label">Description (optional)</label>
                        <textarea name="description" class="form-control" rows="1" maxlength="5000">{{ old('description') }}</textarea>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-plus me-1"></i> Assign
                        </button>
                    </div>
                </div>
            </form>
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Assigned Tasks</h5></div>
        <div class="card-body">
            @if ($tasks->isEmpty())
                <p class="text-muted mb-0">No tasks assigned yet.</p>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Student</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>Assigned By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                        <tr>
                            <td>
                                {{ $task->title }}
                                @if ($task->description)
                                    <small class="d-block text-muted">{{ \Illuminate\Support\Str::limit($task->description, 80) }}</small>
                                @endif
                            </td>
                            <td>{{ optional($task->student)->full_name ?? '—' }}</td>
                            <td>
                                <span class="badge bg-{{ match($task->priority) {
                                    'Urgent' => 'danger',
                                    'High' => 'warning',
                                    'Medium' => 'info',
                                    default => 'secondary',
                                } }}">{{ $task->priority }}</span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $task->status === 'Completed' ? 'success' : ($task->status === 'In Progress' ? 'primary' : 'warning') }}">
                                    {{ $task->status }}
                                </span>
                            </td>
                            <td>{{ optional($task->due_date)->format('M d, Y') ?? '—' }}</td>
                            <td>{{ optional($task->creator)->full_name ?? '—' }}</td>
                            <td>
                                @if ($task->status !== 'Completed' && ((int) $task->user_id === (int) auth()->id() || in_array(auth()->user()->role, ['super_admin', 'school_admin', 'admin'])))
                                <form method="POST" action="{{ route('tasks.complete', $task->id) }}" class="inline"
                                      onsubmit="return confirm('Mark this task as completed?');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success">Complete</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
