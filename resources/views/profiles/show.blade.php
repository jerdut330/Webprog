@extends('layouts.app')

@section('title', $user->name.' · Offcut')

@section('content')
    <header class="profile-heading">
        @if ($user->avatar)
            <img src="{{ Storage::disk('public')->url($user->avatar) }}" class="profile-avatar object-fit-cover" width="88" height="88" alt="">
        @else
            <span class="profile-avatar" aria-hidden="true">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
        @endif
        <div>
            <h1>{{ $user->name }}</h1>
            <p>{{ $user->major }} · {{ $user->faculty->name }}</p>
        </div>
        @if (auth()->user()?->is($user))
            <a class="btn btn-outline-primary profile-edit" href="{{ route('profile.edit') }}">{{ __('Edit profile') }}</a>
        @endif
    </header>

    @include('impact.profile')
    @includeIf('items.profile')
@endsection
