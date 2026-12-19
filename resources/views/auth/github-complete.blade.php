@extends('layouts.app')
@section('title', __('Finish signing up').' · Offcut')
@section('content')
    <section class="oc-mat oc-auth row justify-content-center mx-0 py-5 px-2">
        <div class="col-12 col-md-10 col-lg-7 col-xl-5">
            <a class="offcut-wordmark d-flex justify-content-center mb-4" href="{{ route('home') }}" aria-label="{{ __('Offcut home') }}">
                <span class="offcut-mark" aria-hidden="true"></span>
                Offcut
            </a>
            <div class="card border-0 shadow rounded-4">
                <div class="card-body p-4 p-md-5">
                    <h1 class="text-center">{{ __('Finish signing up') }}</h1>
                    <p class="text-center text-body-secondary">{{ __('You signed in with GitHub. Tell us your faculty and major so your Eco Points count for the right team.') }}</p>
                    <form action="{{ route('github.store') }}" method="post">
                        @csrf
                        @include('profiles.fields', ['user' => (object) ['name' => $signup['name'], 'faculty_id' => null, 'major' => null]])
                        <div class="mb-3">
                            <label class="form-label" for="email">{{ __('Email') }}</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" autocomplete="email" value="{{ old('email', $signup['email']) }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button class="btn btn-primary w-100">{{ __('Create account') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
