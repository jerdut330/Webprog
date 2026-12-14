<div class="mb-3">
    <label class="form-label" for="name">Name</label>
    <input class="form-control" id="name" name="name" autocomplete="name" maxlength="100" value="{{ old('name', $user->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label" for="faculty_id">Faculty</label>
    <select class="form-select" id="faculty_id" name="faculty_id" required>
        <option value="">Choose your faculty</option>
        @foreach ($faculties as $faculty)
            <option value="{{ $faculty->id }}" @selected(old('faculty_id', $user->faculty_id ?? null) == $faculty->id)>{{ $faculty->name }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label" for="major">Major</label>
    <input class="form-control" id="major" name="major" maxlength="100" value="{{ old('major', $user->major ?? '') }}" required>
</div>
