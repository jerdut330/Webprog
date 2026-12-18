@extends('layouts.app')
@section('title', __('Sign in').' · Offcut')
@section('content')
    <div class="mx-auto col-lg-5">
        <h1>{{ __('Sign in') }}</h1>
        <form action="{{ route('login') }}" method="post">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">{{ __('Email') }}</label>
                <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">{{ __('Password') }}</label>
                <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" id="remember" name="remember" @checked(old('remember'))>
                <label class="form-check-label" for="remember">{{ __('Remember me') }}</label>
            </div>
            <button class="btn btn-primary">{{ __('Sign in') }}</button>
            <a href="{{ route('password.request') }}" class="btn btn-link">{{ __('Forgot your password?') }}</a>
        </form>
        @include('auth.github-button')
        <p class="mt-4">{{ __('New to Offcut?') }} <a href="{{ route('register') }}">{{ __('Create an account') }}</a></p>
    </div>
@endsection
