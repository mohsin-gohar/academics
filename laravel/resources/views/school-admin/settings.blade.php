<x-app-layout title="School settings">
    <h2 class="text-2xl font-bold">School public profile and calendar</h2>
    <form method="POST" action="{{ route('school-admin.settings.update') }}" class="bg-white p-4 rounded-lg grid gap-2">@csrf @method('PUT')
        <p>These values appear publicly. Do not include student or staff private information.</p>
        @foreach(['school_name'=>'School name','school_phone'=>'Public phone','school_address'=>'Public address','motto'=>'Motto','website'=>'School website'] as $key=>$label)
            <label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" value="{{ old($key,$school->$key) }}" class="form-control" @required($key==='school_name')>
        @endforeach
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 my-2">
            <div>
                <label for="institution_type" class="form-label">Institution type</label>
                <select id="institution_type" name="institution_type" class="form-select">
                    @foreach(\App\Services\InstitutionProfile::TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(old('institution_type', $school->institution_type ?? 'school') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="currency_code" class="form-label">Currency</label>
                <select id="currency_code" name="currency_code" class="form-select" @disabled($currencyLocked)>
                    @foreach(\App\Services\InstitutionProfile::CURRENCIES as $code)
                        <option value="{{ $code }}" @selected(($currencyLocked ? $school->currencyCode() : old('currency_code', $school->currencyCode())) === $code)>{{ $code }}</option>
                    @endforeach
                </select>
                @if($currencyLocked)
                    <p class="text-sm text-amber-700">Currency is locked because financial records exist. Existing amounts are not converted.</p>
                @else
                    <p class="text-sm text-slate-600">Choose your currency before creating financial records.</p>
                @endif
                @error('currency_code') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="grading_mode" class="form-label">Default grading scale</label>
                <select id="grading_mode" name="grading_mode" class="form-select">
                    @foreach(\App\Services\InstitutionProfile::GRADING_MODES as $key => $label)
                        <option value="{{ $key }}" @selected(old('grading_mode', $school->grading_mode ?? 'percentage') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="attendance_mode" class="form-label">Attendance mode</label>
                <select id="attendance_mode" name="attendance_mode" class="form-select">
                    @foreach(\App\Services\InstitutionProfile::ATTENDANCE_MODES as $key => $label)
                        <option value="{{ $key }}" @selected(old('attendance_mode', $school->attendance_mode ?? 'daily') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <input type="hidden" name="certificate_verification_public" value="0">
        <label class="mb-2"><input type="checkbox" name="certificate_verification_public" value="1" @checked(old('certificate_verification_public', $school->certificate_verification_public ?? false))> Allow public certificate verification by verification code (never shows marks, GPA, email, or phone).</label>
        <label for="primary_color">Primary brand color</label><input id="primary_color" name="primary_color" type="color" value="{{ old('primary_color',$school->primary_color) }}" required>
        <label for="secondary_color">Secondary brand color</label><input id="secondary_color" name="secondary_color" type="color" value="{{ old('secondary_color',$school->secondary_color) }}" required>
        <label for="public_page_title">Public portal title</label><input id="public_page_title" name="public_page_title" maxlength="200" value="{{ old('public_page_title',$settings->public_page_title ?? '') }}" class="form-control">
        <label for="public_page_description">Public description</label><textarea id="public_page_description" name="public_page_description" maxlength="5000" class="form-control">{{ old('public_page_description',$settings->public_page_description ?? '') }}</textarea>
        <button class="btn btn-primary">Save public profile</button>
    </form>
    <section class="bg-white p-4 rounded-lg mt-4">
        <h3 class="font-bold">School calendar</h3>
        <form method="POST" action="{{ route('school-admin.settings.event') }}" class="grid gap-2">@csrf
            <label for="event-title">Event title</label><input id="event-title" name="title" maxlength="200" required class="form-control">
            <label for="event-type">Event type</label><select id="event-type" name="event_type" class="form-select">@foreach(\App\Models\SchoolEvent::TYPES as $type)<option>{{ $type }}</option>@endforeach</select>
            <label for="event-date">Start</label><input id="event-date" name="event_date" type="date" required class="form-control">
            <label for="end-date">End (optional)</label><input id="end-date" name="end_date" type="date" class="form-control">
            <label for="event-description">Description</label><textarea id="event-description" name="description" maxlength="3000" class="form-control"></textarea>
            <label><input type="checkbox" name="is_holiday" value="1"> Holiday</label>
            <label><input type="checkbox" name="is_public" value="1"> Publish on the public website. Confirm no private information.</label>
            <button class="btn btn-primary">Create event</button>
        </form>
        <div class="overflow-x-auto"><table class="table"><thead><tr><th>Event</th><th>Date</th><th>Status</th><th>Visibility</th><th>Actions</th></tr></thead><tbody>
            @forelse($events as $event)<tr><td>{{ $event->title }}</td><td>{{ $event->event_date->format('Y-m-d') }}</td><td>{{ $event->status }}</td><td>{{ $event->is_public ? 'Public' : 'Internal' }}</td><td>
                @if($event->status!=='Cancelled')
                <form method="POST" action="{{ route('school-admin.settings.event-visibility',$event->id) }}">@csrf<input type="hidden" name="is_public" value="{{ $event->is_public ? 0 : 1 }}"><button class="btn btn-outline-primary">{{ $event->is_public ? 'Make internal' : 'Publish publicly' }}</button></form>
                <form method="POST" action="{{ route('school-admin.settings.event-cancel',$event->id) }}">@csrf<button class="btn btn-outline-danger">Cancel event</button></form>
                @endif
            </td></tr>@empty<tr><td colspan="5">No events.</td></tr>@endforelse
        </tbody></table></div>{{ $events->links() }}
    </section>
</x-app-layout>
