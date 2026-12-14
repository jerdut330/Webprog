<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Offcut')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @auth
        <nav class="border-bottom" aria-label="Exchange">
            <div class="container d-flex align-items-center justify-content-end py-2 gap-2">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('dashboard') }}">Dashboard</a>
                @include('exchange.notification-bell')
            </div>
        </nav>
    @endauth
    <main class="container py-4">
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
</body>
</html>
