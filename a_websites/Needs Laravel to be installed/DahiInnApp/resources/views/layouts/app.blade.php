{{-- Dahiinn P11.S3 ID-0055 LOCKED R1 --}}
@php
    $shell = \App\Support\Shell::data();
    $u = $shell['user'];
    $ui = $ui ?? ['locale' => 'en', 'dir' => 'ltr', 'theme' => 'auto', 'ai' => false, 'layout' => 'tiles'];
    $side = ($ui['layout'] ?? 'tiles') === 'sidebar';
    $perm = app(\App\Services\PermissionService::class);
    $settingsUrl = null;
    if ($u->isPlatformOwner() && !$shell['workspace']) {
        $settingsUrl = route('platform.settings');
    } elseif ($perm->can($u, 'settings', 'view')) {
        $settingsUrl = route('settings.index');
    }
    $nextTheme = $ui['theme'] === 'dark' ? 'light' : 'dark';
    // Dark/Light, Tile/Web view, the account links and Logout are shown on Home and in Settings only. Change Password is in Settings only (not on Home).
    // Back and Home sit at the top right of every page except Home. The Settings link is not repeated here: Settings is a tile on Home.
    $isHome = trim($__env->yieldContent('is_home')) !== '';
    $isSettings = request()->routeIs('settings.index', 'platform.settings');
    $showAccount = $isHome || $isSettings;
    // A section page (for example Accounting) lists its sub-features in the page itself, so the second row of tabs is left out there.
    $isSection = request()->routeIs('module.show');
    $platformLook = \App\Support\Edition::canChangeLookForAll($u);
    $subTabs = null;
    if (!$isHome && !$isSection) {
        try {
            $subTabs = app(\App\Services\SubTabService::class)->forPath($u, '/' . ltrim(request()->path(), '/'));
        } catch (\Throwable $e) {
            $subTabs = null;   // the tabs are a help; a problem there never stops the page
        }
    }
    $unread = app(\App\Services\NotificationService::class)->unread($u);
@endphp
<!DOCTYPE html>
<html lang="{{ $ui['locale'] }}" dir="{{ $ui['dir'] }}" data-palette="{{ $ui['palette'] ?? 'ocean' }}" @if ($ui['theme'] !== 'auto') data-theme="{{ $ui['theme'] }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dahiinn') - Dahiinn</title>
    <link rel="stylesheet" href="{{ asset('css/dahiinn.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dahiinn-engine.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dahiinn-mobile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dahiinn-charts.css') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/dahiinn-192.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Dahiinn">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="theme-color" content="#2a72a1">
    <style>
        /* One single row at the top: brand and welcome on the left, the links and Back/Home on the right. */
        .topbar { display: flex; flex-wrap: nowrap; align-items: center; gap: 8px; }
        .topbar-left { flex: 1 1 auto; min-width: 0; display: flex; flex-wrap: nowrap; align-items: center; gap: 8px; }
        .topbar-left .welcome { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .topright { flex: 0 0 auto; display: flex; flex-wrap: nowrap; gap: 4px; align-items: center; margin-inline-start: auto; white-space: nowrap; }
        .topright .toplink, .topright .btn { padding: 5px 9px; font-size: .88rem; }
        .topright form { margin: 0; }
        @media (max-width: 1000px) { .topbar, .topbar-left, .topright { flex-wrap: wrap; white-space: normal; } }
        .pagebar-right { display: flex; gap: 6px; align-items: center; margin-inline-start: 8px; }
        .section-tabs { margin-bottom: 18px; }
        .hotel-tabs { display: flex; gap: 4px; overflow-x: auto; padding: 6px 12px 0; border-bottom: 1px solid rgba(128,128,128,.3); }
        .hotel-tabs form { margin: 0; }
        .hotel-tab { background: transparent; color: inherit; border: 0; border-bottom: 3px solid transparent; padding: 7px 14px; font: inherit; cursor: pointer; white-space: nowrap; opacity: .8; }
        .hotel-tab:hover { opacity: 1; }
        .hotel-tab.active { opacity: 1; font-weight: 700; border-bottom-color: var(--accent, #2a72a1); }
    </style>
</head>
<body class="{{ $side ? 'layout-sidebar' : 'layout-tiles' }}">
<header class="topbar">
    <div class="topbar-left">
        @if ($side)
            <button type="button" class="navtoggle" data-navtoggle>Menu</button>
        @endif
        <a class="brand" href="{{ route('home') }}">{{ \App\Support\Edition::isOwnUse() ? config('app.name') : 'Dahiinn' }}</a>
        <div class="welcome">{{ \App\Support\T::get('welcome') }}, <strong><a href="{{ route('account.show') }}">{{ $u->name }}</a></strong> <span class="muted">- {{ $shell['title'] }}</span></div>
        @if ($shell['showSwitcher'] && \App\Support\Edition::mode() !== 'chain')
            <form method="POST" action="{{ route('property.switch') }}" class="switcher">
                @csrf
                <label for="property-switch" class="sr-only">{{ \App\Support\T::get('all_properties') }}</label>
                <select id="property-switch" name="property" data-autosubmit>
                    <option value="all" @selected($shell['currentId'] === 'all')>{{ \App\Support\T::get('all_properties') }}</option>
                    @foreach ($shell['properties'] as $p)
                        <option value="{{ $p->id }}" @selected($shell['currentId'] === (string) $p->id)>{{ $p->name }}{{ $p->city ? ' - ' . $p->city : '' }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-sm" type="submit">OK</button></noscript>
            </form>
        @endif
        <a class="toplink bell" href="{{ route('notifications.index') }}" title="Notifications">Notifications<span class="bell-count" data-bell-count @if (!$unread) hidden @endif>{{ $unread }}</span></a>
        <span id="sync-badge" data-state="online" title="Connection and sync status">Online</span>
    </div>
    <nav class="topright">
    @if ($isSettings)
        <form method="POST" action="{{ $platformLook ? route('account.theme.all') : route('account.theme') }}" class="inline theme-form">
            @csrf
            <input type="hidden" name="theme" value="{{ $nextTheme }}">
            <button class="toplink" type="submit" title="{{ $platformLook ? 'Changes the whole platform' : 'Changes your view' }}">{{ \App\Support\T::get($nextTheme) }}</button>
        </form>
        <form method="POST" action="{{ $platformLook ? route('account.layout.all') : route('account.layout') }}" class="inline theme-form">
            @csrf
            <input type="hidden" name="layout" value="{{ $side ? 'tiles' : 'sidebar' }}">
            <button class="toplink" type="submit" title="{{ $platformLook ? 'Changes the whole platform' : 'Changes your view' }}">{{ $side ? 'Tile view' : 'Web view' }}</button>
        </form>
        <a class="toplink" href="{{ route('account.password') }}">{{ \App\Support\T::get('change_password') }}</a>
    @endif
    @if ($showAccount)
        <a class="toplink" href="{{ route('public.guide') }}">Guide</a>
        @if (!\App\Support\Edition::isOwnUse() && app(\App\Services\DemoImportService::class)->allowed($u))
            <a class="toplink" href="{{ route('demo.import') }}">Demo data</a>
        @endif
        @if (app(\App\Services\PowerBiService::class)->allowed($u))
            <a class="toplink" href="{{ route('powerbi') }}">Power BI</a>
        @endif
        @if (app(\App\Services\ChainCsvService::class)->allowed($u))
            <a class="toplink" href="{{ route('chaincsv') }}">All-property CSV</a>
        @endif
        @if (app(\App\Services\AgentService::class)->allowed($u))
            <a class="toplink" href="{{ route('agent') }}">AI Assistant</a>
        @endif
        <form method="POST" action="{{ route('logout') }}" data-logout>
            @csrf
            <button class="toplink logout" type="submit">{{ \App\Support\T::get('logout') }}</button>
        </form>
    @endif
    @if (!$isHome)
        <div class="pagebar-right">
            <a class="btn btn-ghost" href="{{ route('home') }}" data-back>{{ \App\Support\T::get('back') }}</a>
            <a class="btn btn-ghost" href="{{ route('home') }}">{{ \App\Support\T::get('home') }}</a>
        </div>
    @endif
    </nav>
</header>
@includeWhen(!empty($dahiinnDemo), 'partials.demo-banner')

@if ($shell['showSwitcher'] && \App\Support\Edition::mode() === 'chain')
    <nav class="hotel-tabs" aria-label="Hotels of the chain">
        <form method="POST" action="{{ route('property.switch') }}">@csrf<input type="hidden" name="property" value="all"><button type="submit" class="hotel-tab {{ $shell['currentId'] === 'all' ? 'active' : '' }}" title="Combined data of all hotels">All hotels</button></form>
        @foreach ($shell['properties'] as $p)
            <form method="POST" action="{{ route('property.switch') }}">@csrf<input type="hidden" name="property" value="{{ $p->id }}"><button type="submit" class="hotel-tab {{ $shell['currentId'] === (string) $p->id ? 'active' : '' }}" title="{{ $p->city }}">{{ $p->name }}</button></form>
        @endforeach
    </nav>
@endif

@if ($shell['workspace'])
    <div class="banner">
        <span>You are working inside this hotel as a platform owner.</span>
        <form method="POST" action="{{ route('platform.workspace.close') }}">
            @csrf
            <button class="btn btn-sm" type="submit">Close workspace</button>
        </form>
    </div>
@endif

@if ($side)
<div class="app-shell">
    @include('partials.sidebar')
    <div class="content">
@endif

@if ($subTabs)
    <div class="pagebar">
        <nav class="subtabs" aria-label="{{ $subTabs['label'] }}">
            @foreach ($subTabs['tabs'] as $t)
                <a class="subtab {{ $t['active'] ? 'active' : '' }}" href="{{ $t['url'] }}" @if ($t['active']) aria-current="page" @endif>{{ $t['label'] }}</a>
            @endforeach
        </nav>
    </div>
@endif

<main class="container">
    @include('partials.flash')
    @yield('content')
</main>
@if ($isSection)
<script>
/* A section page shows its sub-features once, at the top of the page (under the title), not as a second list lower down. */
(function () {
    try {
        var m = document.querySelector('main.container');
        if (!m) { return; }
        var hs = m.querySelectorAll('h2');
        for (var i = 0; i < hs.length; i++) {
            if (hs[i].textContent.trim() !== 'Sub-features') { continue; }
            var b = hs[i].nextElementSibling;
            if (!b || !(b.classList.contains('home-grid') || b.classList.contains('table-wrap'))) { return; }
            hs[i].parentNode.removeChild(hs[i]);
            b.classList.add('section-tabs');
            var head = m.querySelector('.head');
            if (head && head.parentNode === m) { head.parentNode.insertBefore(b, head.nextSibling); } else { m.insertBefore(b, m.firstChild); }
            return;
        }
    } catch (e) { /* the page still works with the list lower down */ }
})();
</script>
@endif

@if ($side)
    </div>
</div>
@endif

@if (!empty($ui['ai']))
    @include('partials.assistant')
@endif

<script src="{{ asset('js/dahiinn.js') }}"></script>
<script src="{{ asset('js/dahiinn-engine.js') }}"></script>
<script src="{{ asset('js/dahiinn-offline.js') }}"></script>
<script src="{{ asset('js/dahiinn-mobile.js') }}"></script>
</body>
</html>
