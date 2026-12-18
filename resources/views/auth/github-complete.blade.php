@extends('layouts.app')
@section('title', __('Finish signing up').' · Offcut')
@section('content')
    <div class="mx-auto col-lg-6">
        <h1>{{ __('Finish signing up') }}</h1>
        <p>{{ __('You signed in with GitHub. Tell us your faculty and major so your Eco Points count for the right team.') }}</p>
        <form action="{{ route('github.complete') }}" method="post">
            @csrf
            @include('profiles.fields', ['user' => (object) ['name' => $signup['name'], 'faculty_id' => null, 'major' => null]])
            <div class="mb-3">
                <label class="form-label" for="email">{{ __('Email') }}</label>
                <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="{{ old('email', $signup['email']) }}" required>
            </div>
            <button class="btn btn-primary">{{ __('Create account') }}</button>
        </form>
    </div>
@endsection
