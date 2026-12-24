@extends('layouts.app')
@section('content')
<div class="container-fluid py-3">
    <h2>School Groups &amp; Branches</h2>
    <p>Group approved campuses while keeping each school's records and access separate.</p>
    @if(auth()->user()->isSuperAdmin())
        <div class="card mb-4"><div class="card-body">
            <h3>Create school group</h3>
            <form method="POST" action="{{ route('school-groups.store') }}" class="row g-2">
                @csrf
                <div class="col-md-5"><label for="group-name">Group name</label><input id="group-name" name="name" class="form-control" maxlength="150" required></div>
                <div class="col-md-5"><label for="group-code">Unique group code</label><input id="group-code" name="code" class="form-control" maxlength="40" required></div>
                <div class="col-md-2 align-self-end"><button type="submit" class="btn btn-primary">Create</button></div>
            </form>
        </div></div>
    @endif
    <div class="list-group">
        @forelse($groups as $group)
            <a class="list-group-item list-group-item-action" href="{{ route('school-groups.show', $group->id) }}"><strong>{{ $group->name }}</strong> ({{ $group->code }}) · {{ $group->branches_count }} branches</a>
        @empty
            <p>No approved group access. Contact the platform administrator to link your branches.</p>
        @endforelse
    </div>
    {{ $groups->links() }}
</div>
@endsection
