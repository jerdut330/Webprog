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
                <label class="form-label" for="whatsapp">WhatsApp number (optional)</label>
                <input class="form-control" type="tel" id="whatsapp" name="whatsapp" autocomplete="tel" value="{{ old('whatsapp', $user->whatsapp) }}" placeholder="+628123456789" aria-describedby="privacy">
                <div class="form-text" id="privacy">Include your country code. You’ll need a number to offer materials. Only the student you select can see it during an active reservation.</div>
            </div>
            <button class="btn btn-primary">Save changes</button>
            <a href="{{ route('profiles.show', $user) }}" class="btn btn-link">Public profile</a>
        </form>
    </div>
@endsection
