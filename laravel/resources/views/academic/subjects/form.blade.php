<x-app-layout :title="$subject->exists ? 'Edit subject' : 'Add subject'">
    <h1 class="h3 mb-4">{{ $subject->exists ? 'Edit subject' : 'Add subject' }}</h1>
    <form method="POST" action="{{ $subject->exists ? route('academic.subjects.update', $subject) : route('academic.subjects.store') }}" class="card card-body">
        @csrf
        @if ($subject->exists)
            @method('PUT')
        @endif

        <div class="row g-3 mb-4">
            @foreach (['subject_code' => 'Subject code', 'subject_name' => 'Subject name', 'credits' => 'Credits'] as $field => $label)
                <div class="{{ $field === 'subject_name' ? 'col-md-6' : 'col-md-3' }}">
                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror"
                           type="{{ $field === 'credits' ? 'number' : 'text' }}" value="{{ old($field, $subject->{$field}) }}" required
                           @if ($field === 'credits') min="0" max="4294967295" @else maxlength="{{ $field === 'subject_code' ? 20 : 150 }}" @endif
                           @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                    @error($field)<div id="{{ $field }}-error" class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach

            <div class="col-md-4">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required
                        @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                    @foreach (['Active', 'Inactive'] as $option)
                        <option value="{{ $option }}" @selected(old('status', $subject->status) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                @error('status')<div id="status-error" class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label for="description" class="form-label">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="10000"
                          class="form-control @error('description') is-invalid @enderror"
                          @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $subject->description) }}</textarea>
                @error('description')<div id="description-error" class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">Save subject</button>
            <a href="{{ route('academic.subjects.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</x-app-layout>
