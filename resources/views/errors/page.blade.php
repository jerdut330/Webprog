{{-- Shared body for error pages: $code, $title and $text come from errors/{code}.blade.php. --}}
@extends('layouts.app')

@section('title', $title.' · Offcut')

@section('content')
    <header class="offcut-page-header">
        <p class="offcut-eyebrow">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
    </header>

    <a class="btn btn-primary" href="{{ url()->previous() }}">{{ __('Go back') }}</a>
    <a class="btn btn-outline-primary ms-2" href="{{ route('home') }}">{{ __('Back to home') }}</a>
@endsection
