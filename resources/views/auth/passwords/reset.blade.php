@extends('layouts.app')
@section('title', __('Reset password').' · Offcut')
@section('content')
    <div class="mx-auto col-lg-5">
        <h1>{{ __('Reset password') }}</h1>
        <form action="{{ route('password.update') }}" method="post">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <label class="form-label" for="email">{{ __('Email') }}</label>
                <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="{{ old('email', $email) }}" required>
            </div>
            @include('auth.passwords.fields')
            <button class="btn btn-primary">{{ __('Set new password') }}</button>
        </form>
    </div>
@endsection
