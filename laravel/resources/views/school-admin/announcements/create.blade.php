@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Post Announcement</h2>

    <div class="card">
        <div class="card-header">Announcement Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('school-admin.announcements.store') }}">
                @csrf

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="title">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="title" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="priority">Priority <span class="text-danger">*</span></label>
                            <select name="priority" id="priority" class="form-control" required>
                                <option value="">Select Priority</option>
                                <option value="Low">Low</option>
                                <option value="Normal" selected>Normal</option>
                                <option value="High">High</option>
                                <option value="Urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="content">Content <span class="text-danger">*</span></label>
                            <textarea name="content" id="content" class="form-control" rows="5" required></textarea>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="target_roles">Target Audience <span class="text-danger">*</span></label>
                            <select name="target_roles" id="target_roles" class="form-control" required>
                                <option value="">Select Audience</option>
                                <option value="all">Everyone (Students, Teachers, Parents)</option>
                                <option value="student">Students Only</option>
                                <option value="parent">Parents Only</option>
                                <option value="teacher">Teachers Only</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mb-3"><label><input type="checkbox" name="is_public" value="1"> Also publish this notice on the public school website (all roles only; no private information)</label></div>
                <div class="text-end">
                    <button type="submit" class="btn btn-primary">Post Announcement</button>
                    <a href="{{ route('school-admin.announcements') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection