{{-- Standalone on purpose: the shared layout reads the database, which may be what failed. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>{{ __('Something went wrong') }} · Offcut</title>
    @vite(['resources/css/app.css'])
</head>
<body class="offcut-body">
    <main class="container-fluid offcut-frame offcut-content">
        <header class="offcut-page-header">
            <p class="offcut-eyebrow">500</p>
            <h1>{{ __('Something went wrong') }}</h1>
            <p>{{ __('Offcut hit an error. Try again in a moment.') }}</p>
        </header>
        <a class="btn btn-primary" href="/">{{ __('Back to home') }}</a>
    </main>
</body>
</html>
