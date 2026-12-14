@extends('layouts.app')
@section('title', 'Forgotten password · Offcut')
@section('content')
    <div class="mx-auto col-lg-5">
        <h1>Forgot your password?</h1>
        <p>Enter your account email and we’ll send you a link to reset your password.</p>
        <form action="{{ route('password.email') }}" method="post">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
            </div>
            <button class="btn btn-primary">Email reset link</button>
        </form>
    </div>
@endsection
