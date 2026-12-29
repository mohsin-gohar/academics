<x-app-layout title="School accounts">
    <h2 class="text-2xl font-bold">Staff and family accounts</h2>
    <p>@if (config('app.academics_demo')) New email-based accounts are unavailable in this demo until email delivery is configured. Existing accounts can sign in. @else Use only confirmed account-holder email addresses. New users choose their own password through <a href="{{ route('password.request') }}">Forgot Password</a>; email delivery must be configured. No temporary passwords are displayed or mailed automatically. @endif</p>
    <a href="{{ route('student.students.create') }}">Add a student and portal account</a>
    <section class="bg-white p-4 rounded-lg my-4">
        <h3 class="font-bold">Create staff or parent account</h3>
        <form method="POST" action="{{ route('school-admin.accounts.store') }}" class="grid gap-2">@csrf
            <label for="account-name">Full name</label><input id="account-name" name="full_name" required maxlength="100" class="form-control">
            <label for="account-email">Account email</label><input id="account-email" name="email" type="email" required maxlength="150" class="form-control">
            <label for="account-role">Role</label><select id="account-role" name="role" required class="form-select">@foreach($roles as $role)<option value="{{ $role }}">{{ ucwords(str_replace('_',' ',$role)) }}</option>@endforeach</select>
            <button class="btn btn-primary" @disabled(config('app.academics_demo'))>Create account</button>
        </form>
        <div class="overflow-x-auto"><table class="table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Access</th><th>Action</th></tr></thead><tbody>
            @forelse($accounts as $account)<tr><td>{{ $account->full_name }}</td><td>{{ $account->email }}</td><td>{{ $account->role }}</td><td>{{ $account->is_active ? 'Enabled' : 'Disabled' }}</td><td><form method="POST" action="{{ route('school-admin.accounts.access',$account->id) }}">@csrf<input type="hidden" name="is_active" value="{{ $account->is_active ? 0 : 1 }}"><button class="btn btn-outline-secondary">{{ $account->is_active ? 'Disable' : 'Enable' }}</button></form></td></tr>
            @empty<tr><td colspan="5">No staff/family accounts.</td></tr>@endforelse
        </tbody></table></div>{{ $accounts->links() }}
    </section>
    <section class="bg-white p-4 rounded-lg">
        <h3 class="font-bold">Grant parent/guardian access</h3>
        <p>Confirm guardianship using school records before granting access. This form does not independently verify guardianship.</p>
        <form method="POST" action="{{ route('school-admin.accounts.link') }}" class="grid gap-2">@csrf
            <label for="parent-id">Active parent account</label><select id="parent-id" name="parent_id" required class="form-select">@foreach($parents as $parent)<option value="{{ $parent->id }}">{{ $parent->full_name }} ({{ $parent->email }})</option>@endforeach</select>
            <label for="child-id">Active student</label><select id="child-id" name="student_id" required class="form-select">@foreach($students as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->student_number }})</option>@endforeach</select>
            <label for="relationship">Relationship</label><input id="relationship" name="relationship" required maxlength="50" class="form-control">
            <label><input type="checkbox" name="verified_guardian" value="1" required> I have confirmed this account holder is authorized to access the child's school records.</label>
            <button class="btn btn-primary" @disabled($parents->isEmpty() || $students->isEmpty())>Grant parent access</button>
        </form>
        <div class="overflow-x-auto"><table class="table"><thead><tr><th>Parent</th><th>Student</th><th>Relationship</th><th>Action</th></tr></thead><tbody>
            @forelse($links as $link)<tr><td>{{ $link->parent->full_name }}</td><td>{{ $link->student->full_name }}</td><td>{{ $link->relationship }}</td><td><form method="POST" action="{{ route('school-admin.accounts.unlink',$link->id) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger">Revoke access</button></form></td></tr>
            @empty<tr><td colspan="4">No linked families.</td></tr>@endforelse
        </tbody></table></div>{{ $links->links() }}
    </section>
</x-app-layout>
