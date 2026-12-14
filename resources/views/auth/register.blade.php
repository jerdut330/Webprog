@extends('layouts.app')
@section('title', 'Create an account · Offcut')
@section('content')
    <div class="mx-auto col-lg-6">
        <h1>Create your account</h1>
        <p>Join the material exchange at BINUS University Alam Sutera.</p>
        <form action="{{ route('register') }}" method="post">
            @csrf
            @include('profiles.fields')
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
            </div>
            @include('auth.passwords.fields')
            <button class="btn btn-primary">Create account</button>
        </form>
        <p class="mt-4">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
@endsection
