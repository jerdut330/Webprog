@extends('layouts.app')
@section('title', __('Create an account').' · Offcut')
@section('content')
    <section class="oc-mat oc-auth row justify-content-center mx-0 py-5 px-2">
        <div class="col-12 col-md-10 col-lg-7 col-xl-5">
            <a class="offcut-wordmark d-flex justify-content-center mb-4" href="{{ route('home') }}" aria-label="{{ __('Offcut home') }}">
                <span class="offcut-mark" aria-hidden="true"></span>
                Offcut
            </a>
            <div class="card border-0 shadow rounded-4">
                <div class="card-body p-4 p-md-5">
                    <h1 class="text-center">{{ __('Create your account') }}</h1>
                    <p class="text-center text-body-secondary">{{ __('Join the material exchange at BINUS University Alam Sutera.') }}</p>
                    <form action="{{ route('register') }}" method="post">
                        @csrf
                        @include('profiles.fields')
                        <div class="mb-3">
                            <label class="form-label" for="email">{{ __('Email') }}</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @include('auth.passwords.fields')
                        <button class="btn btn-primary w-100">{{ __('Create account') }}</button>
                    </form>
                    @include('auth.github-button')
                    <p class="text-center mt-4 mb-0">{{ __('Already registered?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
                </div>
            </div>
        </div>
    </section>
@endsection
