@extends('layouts.app')
@section('title', 'Edit profile · Offcut')
@section('content')
    <div class="mx-auto col-lg-6">
        <h1>Edit your profile</h1>
        <form action="{{ route('profile.update') }}" method="post" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            @include('profiles.fields')
            <div class="mb-3">
                <label class="form-label" for="avatar">Avatar</label>
                <input type="file" class="form-control" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help">
                <div class="form-text" id="avatar-help">JPG, PNG or WebP up to 2 MB. Visible on your public profile.</div>
                @if ($user->avatar)
                    <div class="form-check mt-2">
                        <input type="checkbox" class="form-check-input" id="remove-avatar" name="remove_avatar" value="1">
                        <label class="form-check-label" for="remove-avatar">Remove current avatar</label>
                    </div>
                @endif
            </div>
            <div class="mb-3">
                <label class="form-label" for="whatsapp">WhatsApp number (optional)</label>
                <input class="form-control" type="tel" id="whatsapp" name="whatsapp" autocomplete="tel" value="{{ old('whatsapp', $user->whatsapp) }}" placeholder="+628123456789" aria-describedby="privacy">
                <div class="form-text" id="privacy">Include your country code. You’ll need a number to offer materials. Only the student you select can see it during an active reservation.</div>
            </div>
            <button class="btn btn-primary">Save changes</button>
            <a href="{{ route('profiles.show', $user) }}" class="btn btn-link">Public profile</a>
        </form>
    </div>
@endsection
