@extends('layouts.app')
@section('content')
    <nav class="nav nav-tabs gap-1 mb-4" aria-label="{{ __('Admin') }}">
        <a href="{{ route('admin.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.index')])
            @if (request()->routeIs('admin.index')) aria-current="page" @endif>{{ __('Item Reports') }}</a>
        <a href="{{ route('admin.users.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.users.*')])
            @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>{{ __('Accounts') }}</a>
        <a href="{{ route('admin.categories.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.categories.*')])
            @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>{{ __('Categories') }}</a>
    </nav>
    @yield('adminContent')
@endsection
