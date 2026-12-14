@extends('layouts.app')
@section('title', $user->name.' · Offcut')
@section('content')
    <header class="d-flex align-items-center gap-3 mb-4">
        <div>
            <h1>{{ $user->name }}</h1>
            <p class="mb-0">{{ $user->major }} · {{ $user->faculty->name }}</p>
        </div>
        @if (auth()->user()?->is($user))
            <a class="btn btn-outline-primary ms-auto" href="{{ route('profile.edit') }}">Edit profile</a>
        @endif
    </header>
    @includeIf('impact.profile')
    @includeIf('items.profile')
@endsection
