@extends('layouts.app')
@section('title', __('Forgotten password').' · Offcut')
@section('content')
    <div class="mx-auto col-lg-5">
        <h1>{{ __('Forgot your password?') }}</h1>
        <p>{{ __('Enter your account email and we’ll send you a link to reset your password.') }}</p>
        <form action="{{ route('password.email') }}" method="post">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">{{ __('Email') }}</label>
                <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
            </div>
            <button class="btn btn-primary">{{ __('Email reset link') }}</button>
        </form>
    </div>
@endsection
