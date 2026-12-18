@extends('layouts.app')
@section('title', __('Create an account').' · Offcut')
@section('content')
    <div class="mx-auto col-lg-6">
        <h1>{{ __('Create your account') }}</h1>
        <p>{{ __('Join the material exchange at BINUS University Alam Sutera.') }}</p>
        <form action="{{ route('register') }}" method="post">
            @csrf
            @include('profiles.fields')
            <div class="mb-3">
                <label class="form-label" for="email">{{ __('Email') }}</label>
                <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
            </div>
            @include('auth.passwords.fields')
            <button class="btn btn-primary">{{ __('Create account') }}</button>
        </form>
        @include('auth.github-button')
        <p class="mt-4">{{ __('Already registered?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
    </div>
@endsection
