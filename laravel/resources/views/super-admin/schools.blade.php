<x-app-layout title="School management">
    <h2 class="text-2xl font-bold">School and branch onboarding</h2>
    <p>Creates an isolated school with the existing 30-day trial policy. No payment, email or automatic sign-in is performed.</p>
    <form method="POST" action="{{ route('super-admin.schools.store') }}" class="bg-white p-4 rounded-lg grid gap-2">@csrf
        <label for="school-name">School name</label><input id="school-name" name="school_name" maxlength="150" required class="form-control">
        <label for="school-code">Unique school code</label><input id="school-code" name="school_code" maxlength="20" required class="form-control">
        <label for="school-email">School email</label><input id="school-email" type="email" name="school_email" maxlength="150" required class="form-control">
        <label for="school-phone">School phone</label><input id="school-phone" name="school_phone" maxlength="20" class="form-control">
        <label for="school-address">School address</label><input id="school-address" name="school_address" maxlength="500" class="form-control">
        <label for="owner-name">Owner / administrator name</label><input id="owner-name" name="owner_name" maxlength="100" required class="form-control">
        <label for="admin-email">Administrator's verified email</label><input id="admin-email" type="email" name="admin_email" maxlength="150" required class="form-control">
        <label for="group-id">Optional school group</label><select id="group-id" name="group_id" class="form-select"><option value="">Independent school</option>@foreach($groups as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</select>
        <button class="btn btn-primary">Create school and administrator</button>
    </form>
    <div class="overflow-x-auto mt-4"><table class="table bg-white"><thead><tr><th>School</th><th>Status</th><th>Accounts</th><th>Trial ends</th><th>Access</th></tr></thead><tbody>
        @forelse($schools as $school)
            <tr><td>{{ $school->school_name }} ({{ $school->school_code }})</td><td>{{ $school->status }}</td><td>{{ $school->users_count }}</td><td>{{ $school->trial_ends_at?->format('Y-m-d') ?? '—' }}</td><td><form method="POST" action="{{ route('super-admin.schools.access',$school->id) }}">@csrf
            <label for="status-{{ $school->id }}">Access status</label><select id="status-{{ $school->id }}" name="status" class="form-select">@foreach(['active','trial','suspended','disabled'] as $status)<option @selected($status===$school->status)>{{ $status }}</option>@endforeach</select><button class="btn btn-outline-primary">Update access</button>
            </form></td></tr>
        @empty<tr><td colspan="5">No schools.</td></tr>@endforelse
    </tbody></table></div>{{ $schools->links() }}
</x-app-layout>
