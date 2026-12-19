@extends('layouts.app')
@section('title', __('Forgotten password').' · Offcut')
@section('content')
    <section class="oc-mat oc-auth row justify-content-center mx-0 py-5 px-2">
        <div class="col-12 col-md-8 col-lg-5 col-xl-4">
            <a class="offcut-wordmark d-flex justify-content-center mb-4" href="{{ route('home') }}" aria-label="{{ __('Offcut home') }}">
                <span class="offcut-mark" aria-hidden="true"></span>
                Offcut
            </a>
            <div class="card border-0 shadow rounded-4">
                <div class="card-body p-4 p-md-5">
                    <h1 class="text-center">{{ __('Forgot your password?') }}</h1>
                    <p class="text-center text-body-secondary">{{ __('Enter your account email and we’ll send you a link to reset your password.') }}</p>
                    <form action="{{ route('password.email') }}" method="post">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="email">{{ __('Email') }}</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button class="btn btn-primary w-100">{{ __('Email reset link') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
