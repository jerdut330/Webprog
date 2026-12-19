@extends('layouts.app')
@section('title', __('Sign in').' · Offcut')
@section('content')
    <section class="oc-mat oc-auth row justify-content-center mx-0 py-5 px-2">
        <div class="col-12 col-md-8 col-lg-5 col-xl-4">
            <a class="offcut-wordmark d-flex justify-content-center mb-4" href="{{ route('home') }}" aria-label="{{ __('Offcut home') }}">
                <span class="offcut-mark" aria-hidden="true"></span>
                Offcut
            </a>
            <div class="card border-0 shadow rounded-4">
                <div class="card-body p-4 p-md-5">
                    <h1 class="text-center">{{ __('Sign in') }}</h1>
                    <form action="{{ route('login') }}" method="post">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="email">{{ __('Email') }}</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">{{ __('Password') }}</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" autocomplete="current-password" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">{{ __('Remember me') }}</label>
                        </div>
                        <button class="btn btn-primary w-100">{{ __('Sign in') }}</button>
                        <p class="text-center mt-3 mb-0"><a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a></p>
                    </form>
                    @include('auth.github-button')
                    <p class="text-center mt-4 mb-0">{{ __('New to Offcut?') }} <a href="{{ route('register') }}">{{ __('Create an account') }}</a></p>
                </div>
            </div>
        </div>
    </section>
@endsection
