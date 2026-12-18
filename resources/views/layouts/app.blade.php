<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Offcut')</title>
    <script>
        {{-- Pick the theme before the page paints: the saved choice, else the device setting. --}}
        (() => {
            let saved = null;
            try { saved = localStorage.getItem('offcut-theme'); } catch (e) {}
            const dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="offcut-body">
    <a class="visually-hidden-focusable offcut-skip-link" href="#main-content">{{ __('nav.skip') }}</a>
    <header class="offcut-header">
        <nav class="navbar navbar-expand-xl" aria-label="{{ __('nav.main') }}">
            <div class="container offcut-frame">
                <a class="navbar-brand offcut-wordmark" href="{{ route('home') }}" aria-label="{{ __('Offcut home') }}">
                    <span class="offcut-mark" aria-hidden="true"></span>
                    Offcut
                </a>
                <button class="oc-theme-toggle ms-auto me-2 ms-xl-0 me-xl-0" type="button" data-theme-toggle aria-pressed="false">
                    <span class="visually-hidden">{{ __('nav.dark_mode') }}</span>
                    <svg class="oc-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z"/></svg>
                    <svg class="oc-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
                <button class="navbar-toggler offcut-menu-toggle" type="button" data-bs-toggle="collapse"
                        data-bs-target="#offcut-navigation" aria-controls="offcut-navigation" aria-expanded="false" aria-label="{{ __('nav.toggle') }}">
                    <span aria-hidden="true"></span>
                </button>
                <div class="collapse navbar-collapse" id="offcut-navigation">
                    <div class="navbar-nav offcut-main-nav">
                        <a href="{{ route('items.index') }}" @class(['nav-link', 'active' => request()->routeIs('items.*')])
                            @if (request()->routeIs('items.index')) aria-current="page" @endif>{{ __('nav.browse') }}</a>
                        @if (Route::has('projects.index'))
                            <a href="{{ route('projects.index') }}" @class(['nav-link', 'active' => request()->routeIs('projects.*')])
                                @if (request()->routeIs('projects.index')) aria-current="page" @endif>{{ __('nav.gallery') }}</a>
                        @endif
                        <a href="{{ route('leaderboard.index') }}" @class(['nav-link', 'active' => request()->routeIs('leaderboard.index')])
                            @if (request()->routeIs('leaderboard.index')) aria-current="page" @endif>{{ __('nav.leaderboard') }}</a>
                    </div>
                    <div class="offcut-auth-nav">
                        <div class="btn-group btn-group-sm oc-language" role="group" aria-label="{{ __('nav.language') }}">
                            @foreach (config('offcut.locales') as $code => $language)
                                <a href="{{ route('language.switch', $code) }}" lang="{{ $code }}" title="{{ $language }}"
                                   @class(['btn', 'btn-primary' => app()->getLocale() === $code, 'btn-outline-primary' => app()->getLocale() !== $code])
                                   @if (app()->getLocale() === $code) aria-current="true" @endif>{{ Str::upper($code) }}</a>
                            @endforeach
                        </div>
                        @auth
                            <a class="nav-link" href="{{ route('dashboard') }}"
                               @if (request()->routeIs('dashboard')) aria-current="page" @endif>{{ __('nav.dashboard') }}</a>
                            @includeIf('exchange.notification-bell')
                            <div class="dropdown">
                                <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" type="button" aria-expanded="false">{{ __('nav.account') }}</button>
                                <ul class="dropdown-menu dropdown-menu-xl-end">
                                    <li><a class="dropdown-item" href="{{ route('profiles.show', auth()->user()) }}">{{ __('nav.my_profile') }}</a></li>
                                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}">{{ __('nav.edit_profile') }}</a></li>
                                    @can('moderate')
                                        <li><a class="dropdown-item" href="{{ route('admin.index') }}">{{ __('nav.admin') }}</a></li>
                                    @endcan
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('logout') }}" method="post">
                                            @csrf
                                            <button class="dropdown-item" type="submit">{{ __('nav.sign_out') }}</button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        @else
                            <a class="nav-link" href="{{ route('login') }}">{{ __('nav.sign_in') }}</a>
                            <a class="btn btn-primary" href="{{ route('register') }}">{{ __('nav.join') }}</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main id="main-content" class="container offcut-frame offcut-content" tabindex="-1">
        @if (session('status'))
            <p class="alert alert-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="alert alert-danger ps-5" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>

    <footer class="offcut-footer">
        <div class="container offcut-frame">
            <a class="offcut-wordmark" href="{{ route('home') }}" aria-label="{{ __('Offcut home') }}">
                <span class="offcut-mark" aria-hidden="true"></span>
                Offcut
            </a>
            <span>{{ config('offcut.campus', 'BINUS University Alam Sutera') }}</span>
        </div>
    </footer>
</body>
</html>
