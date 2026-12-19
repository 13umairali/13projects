{{-- Dahiinn P1.S1 ID-0056 LOCKED R1 --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Hotel management in the cloud') - Dahiinn</title>
    <link rel="stylesheet" href="{{ asset('css/dahiinn.css') }}">
</head>
<body>
<header class="pub-header">
    <a class="brand" href="{{ route('public.home') }}">Dahiinn</a>
    <nav class="pub-nav">
        <a href="{{ route('public.home') }}#features">Key features</a>
        <a href="{{ route('public.home') }}#plans">Plans</a>
        <a href="{{ route('public.guide') }}">Guide</a>
        @if (auth()->check())
            <a href="{{ route('home') }}">Open my workspace</a>
        @else
            <a href="{{ route('login') }}">Sign in</a>
        @endif
        <a class="btn btn-primary" href="{{ route('public.register') }}">Start Trial</a>
    </nav>
</header>

<main>
    @include('partials.flash')
    @yield('content')
</main>

<footer class="pub-footer">Dahiinn - hotel management for single hotels, chains and groups.</footer>
<script src="{{ asset('js/dahiinn.js') }}"></script>
</body>
</html>
