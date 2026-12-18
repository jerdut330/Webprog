@extends('layouts.app')

@section('title', __('Page not found').' · Offcut')

@section('content')
    <header class="offcut-page-header">
        <p class="offcut-eyebrow">404</p>
        <h1>{{ __('Page not found') }}</h1>
        <p>{{ __('This page does not exist, or the item was removed.') }}</p>
    </header>

    <a class="btn btn-primary" href="{{ route('items.index') }}">{{ __('Browse materials') }}</a>
    <a class="btn btn-outline-primary ms-2" href="{{ route('home') }}">{{ __('Back to home') }}</a>
@endsection
