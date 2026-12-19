<div class="mb-3">
    <label class="form-label" for="name">{{ __('Name') }}</label>
    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" autocomplete="name" maxlength="100" value="{{ old('name', $user->name ?? '') }}" required>
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
<div class="mb-3">
    <label class="form-label" for="faculty_id">{{ __('Faculty') }}</label>
    <select class="form-select @error('faculty_id') is-invalid @enderror" id="faculty_id" name="faculty_id" required>
        <option value="">{{ __('Choose your faculty') }}</option>
        @foreach ($faculties as $faculty)
            <option value="{{ $faculty->id }}" @selected(old('faculty_id', $user->faculty_id ?? null) == $faculty->id)>{{ $faculty->name }}</option>
        @endforeach
    </select>
    @error('faculty_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
<div class="mb-3">
    <label class="form-label" for="major">{{ __('Major') }}</label>
    <input class="form-control @error('major') is-invalid @enderror" id="major" name="major" maxlength="100" value="{{ old('major', $user->major ?? '') }}" required>
    @error('major')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
