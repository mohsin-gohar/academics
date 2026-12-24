@extends('layouts.app')
@section('content')
<div class="container-fluid py-3">
    <a href="{{ route('school-groups.index') }}">Back to School Groups</a>
    <h2 class="mt-2 mb-1">{{ $group->name }}</h2>
    <p class="text-muted">Group access displays aggregates only; ordinary school records stay tenant-scoped.</p>
    @php
        $accessibleBranches = $branches->filter(fn ($branch) => $branch->isAccessible());
        $visibleBranches = auth()->user()->isSuperAdmin() ? $branches : $accessibleBranches;
    @endphp
    <div class="row g-3 mb-4" aria-label="Group summary">
        <div class="col-12 col-md-4"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">Linked branches</div>
            <div class="fs-3 fw-bold" data-testid="linked-branches">{{ $branches->count() }}</div>
        </div></div></div>
        <div class="col-12 col-md-4"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">Accessible branches</div>
            <div class="fs-3 fw-bold" data-testid="accessible-branches">{{ $accessibleBranches->count() }}</div>
        </div></div></div>
        <div class="col-12 col-md-4"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">Visible active students</div>
            <div class="fs-3 fw-bold" data-testid="visible-students">{{ $visibleBranches->sum('students_count') }}</div>
        </div></div></div>
    </div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Branch</th><th>Code</th><th>Access</th><th>Active students</th></tr></thead><tbody>
    @forelse($branches as $branch)
        <tr><td>{{ $branch->school_name }}</td><td>{{ $branch->school_code }}</td><td>{{ $branch->isAccessible() ? 'Accessible' : 'Restricted' }}</td><td>{{ auth()->user()->isSuperAdmin() || $branch->isAccessible() ? $branch->students_count : 'Restricted' }}</td></tr>
    @empty
        <tr><td colspan="4">No branches linked.</td></tr>
    @endforelse
    </tbody></table></div>
    @if(auth()->user()->isSuperAdmin())
        <section class="card mb-3"><div class="card-body">
            <h3>Link an existing school</h3>
            <form method="POST" action="{{ route('school-groups.branches.attach', $group->id) }}">
                @csrf
                <label for="school-id">Available school</label>
                <select id="school-id" name="school_id" class="form-select mb-2" required><option value="">Choose school</option>
                    @foreach($availableSchools as $school)<option value="{{ $school->id }}">{{ $school->school_name }} ({{ $school->school_code }})</option>@endforeach
                </select>
                <button type="submit" class="btn btn-primary" @disabled($availableSchools->isEmpty())>Link school</button>
            </form>
        </div></section>
        <section class="card"><div class="card-body">
            <h3>Group summary managers</h3>
            <p>Only explicitly approved active school administrators can access the consolidated overview.</p>
            <form method="POST" action="{{ route('school-groups.managers.grant', $group->id) }}">
                @csrf
                <label for="manager-id">Eligible administrator</label>
                <select id="manager-id" name="user_id" class="form-select mb-2" required><option value="">Choose administrator</option>
                    @foreach($eligibleManagers as $manager)<option value="{{ $manager->id }}">{{ $manager->full_name }} (school ID {{ $manager->school_id }})</option>@endforeach
                </select>
                <button type="submit" class="btn btn-primary" @disabled($eligibleManagers->isEmpty())>Grant group summary access</button>
            </form>
            @foreach($managers as $manager)
                <form method="POST" action="{{ route('school-groups.managers.revoke', [$group->id, $manager->id]) }}" class="mt-3">
                    @csrf @method('DELETE')
                    {{ $manager->full_name }} <button type="submit" class="btn btn-outline-danger">Revoke access</button>
                </form>
            @endforeach
        </div></section>
    @endif
</div>
@endsection
