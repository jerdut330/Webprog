@extends('layouts.app')
@section('title', __('Edit profile').' · Offcut')
@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-md-10 col-lg-7 col-xl-5">
            <div class="card border-0 shadow rounded-4 oc-form-card">
                <div class="card-body p-4 p-md-5">
                    <h1 class="text-center">{{ __('Edit your profile') }}</h1>
                    <form action="{{ route('profile.update') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        @include('profiles.fields')
                        <div class="mb-3">
                            <label class="form-label" for="avatar">{{ __('Avatar') }}</label>
                            <input type="file" class="form-control @error('avatar') is-invalid @enderror" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help">
                            <div class="form-text" id="avatar-help">{{ __('JPG, PNG or WebP up to 2 MB. Visible on your public profile.') }}</div>
                            @error('avatar')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if ($user->avatar)
                                <div class="form-check mt-2">
                                    <input type="checkbox" class="form-check-input" id="remove-avatar" name="remove_avatar" value="1">
                                    <label class="form-check-label" for="remove-avatar">{{ __('Remove current avatar') }}</label>
                                </div>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="whatsapp">{{ __('WhatsApp number (needed to offer items)') }}</label>
                            <input class="form-control @error('whatsapp') is-invalid @enderror" type="tel" id="whatsapp" name="whatsapp" autocomplete="tel" value="{{ old('whatsapp', $user->whatsapp) }}" placeholder="+628123456789" aria-describedby="privacy">
                            <div class="form-text" id="privacy">{{ __('Include your country code. You’ll need a number to offer materials. Only the student you select can see it during an active reservation.') }}</div>
                            @error('whatsapp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button class="btn btn-primary">{{ __('Save changes') }}</button>
                        <a href="{{ route('profiles.show', $user) }}" class="btn btn-link">{{ __('Public profile') }}</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
