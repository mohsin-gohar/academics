@extends('layouts.app')
@section('content')
<h2 class="mb-2">School asset register</h2>
<p class="text-muted">Track campus equipment and facilities, schedule maintenance, and retain retired asset history. This register does not record payments or accounting entries.</p>
<div class="row g-3 mb-3">
    @foreach(['in_service' => 'In service', 'maintenance' => 'Maintenance', 'retired' => 'Retired'] as $key => $label)
    <div class="col-4"><a href="{{ route('school-assets.index',['status'=>$key]) }}" class="card text-decoration-none {{ $status===$key?'border-primary':'' }}"><div class="card-body"><div class="text-muted small">{{ $label }}</div><strong class="h4">{{ $counts[$key] ?? 0 }}</strong></div></a></div>
    @endforeach
</div>
<div class="card mb-4"><div class="card-body"><h3 class="h5">Register new asset</h3>
<form action="{{ route('school-assets.store') }}" method="POST">@csrf
    <div class="row g-3">
        <div class="col-md-4"><label for="asset-code" class="form-label">Asset code</label><input id="asset-code" name="code" class="form-control" maxlength="50" required placeholder="LAB-PC-01"></div>
        <div class="col-md-4"><label for="asset-name" class="form-label">Asset name</label><input id="asset-name" name="name" class="form-control" maxlength="100" required></div>
        <div class="col-md-4"><label for="asset-category" class="form-label">Category</label><input id="asset-category" name="category" class="form-control" maxlength="60" required placeholder="IT, furniture, sports"></div>
        <div class="col-md-6"><label for="asset-location" class="form-label">Location</label><input id="asset-location" name="location" class="form-control" maxlength="100"></div>
        <div class="col-md-6"><label for="asset-date" class="form-label">Acquired on</label><input id="asset-date" name="acquired_on" type="date" class="form-control" max="{{ today()->toDateString() }}"></div>
    </div><button class="btn btn-primary mt-3">Register asset</button>
</form></div></div>
<div class="card mb-4"><div class="card-body">
    <div class="d-flex align-items-center justify-content-between gap-2"><h3 class="h5">Assets</h3><a href="{{ route('school-assets.index') }}" class="btn btn-sm btn-outline-secondary">All assets</a></div>
    @forelse($assets as $asset)
    <details class="border rounded p-3 mb-3">
        <summary><strong>{{ $asset->code }} · {{ $asset->name }}</strong> · <span class="badge bg-secondary">{{ ucfirst(str_replace('_',' ',$asset->status)) }}</span></summary>
        <p class="text-muted mt-2">{{ $asset->category }} · {{ $asset->location ?: 'No location' }} · {{ $asset->maintenance_count }} maintenance requests</p>
        @if($asset->status !== 'retired')
        <form action="{{ route('school-assets.update',$asset->id) }}" method="POST" class="row g-2">@csrf @method('PUT')
            <div class="col-md-4"><label for="code-{{ $asset->id }}" class="form-label">Code</label><input id="code-{{ $asset->id }}" name="code" class="form-control" value="{{ $asset->code }}" required maxlength="50"></div>
            <div class="col-md-4"><label for="name-{{ $asset->id }}" class="form-label">Name</label><input id="name-{{ $asset->id }}" name="name" class="form-control" value="{{ $asset->name }}" required maxlength="100"></div>
            <div class="col-md-4"><label for="category-{{ $asset->id }}" class="form-label">Category</label><input id="category-{{ $asset->id }}" name="category" class="form-control" value="{{ $asset->category }}" required maxlength="60"></div>
            <div class="col-md-6"><label for="location-{{ $asset->id }}" class="form-label">Location</label><input id="location-{{ $asset->id }}" name="location" class="form-control" value="{{ $asset->location }}" maxlength="100"></div>
            <div class="col-md-6"><label for="acquired-{{ $asset->id }}" class="form-label">Acquired on</label><input id="acquired-{{ $asset->id }}" name="acquired_on" type="date" class="form-control" value="{{ $asset->acquired_on?->format('Y-m-d') }}" max="{{ today()->toDateString() }}"></div>
            <div class="col-12"><button class="btn btn-sm btn-outline-primary">Save asset</button></div>
        </form>
        @endif
        @if($asset->status==='in_service')
        <form action="{{ route('school-assets.maintenance.open',$asset->id) }}" method="POST" class="mt-3">@csrf
            <label for="issue-{{ $asset->id }}" class="form-label">Maintenance issue</label><input id="issue-{{ $asset->id }}" name="issue" class="form-control mb-2" maxlength="200" required>
            <label for="schedule-{{ $asset->id }}" class="form-label">Scheduled date (optional)</label><input id="schedule-{{ $asset->id }}" name="scheduled_on" type="date" class="form-control mb-2"><button class="btn btn-sm btn-primary">Open maintenance</button>
        </form>
        <form action="{{ route('school-assets.retire',$asset->id) }}" method="POST" class="mt-2">@csrf<button class="btn btn-sm btn-outline-secondary">Retire asset</button></form>
        @endif
    </details>
    @empty <p class="text-muted">No assets recorded.</p> @endforelse
    {{ $assets->links() }}
</div></div>
<div class="card"><div class="card-body"><h3 class="h5">Maintenance history</h3>
    @forelse($jobs as $job)
    <div class="border-bottom py-3">
        <strong>{{ $job->asset?->code ?? 'Unavailable asset' }} — {{ $job->issue }}</strong>
        <span class="badge bg-secondary">{{ ucfirst($job->status) }}</span>
        <p class="text-muted mb-1">Scheduled: {{ $job->scheduled_on?->format('Y-m-d') ?? 'Not scheduled' }}</p>
        @if($job->status==='open' && $job->asset)
        <form action="{{ route('school-assets.maintenance.close',$job->id) }}" method="POST">@csrf
            <label class="form-label" for="resolution-{{ $job->id }}">Resolution</label><textarea id="resolution-{{ $job->id }}" name="resolution" class="form-control mb-2" required maxlength="1000"></textarea>
            <label class="form-label" for="closed-{{ $job->id }}">Completion date</label><input id="closed-{{ $job->id }}" name="closed_on" type="date" class="form-control mb-2" required value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}"><button class="btn btn-sm btn-success">Complete maintenance</button>
        </form>
        @else <p class="mb-0">{{ $job->resolution }} · {{ $job->closed_on?->format('Y-m-d') }}</p> @endif
    </div>
    @empty <p class="text-muted">No maintenance records.</p> @endforelse
    {{ $jobs->links() }}
</div></div>
@endsection
