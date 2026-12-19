{{-- Dahiinn P1.S3 ID-0039 LOCKED R8 --}}
@php
    $nav = \App\Support\Nav::tree($u);
    $cur = request()->url();
    $consoleLinks = [];
    if ($shell['platform'] && !$shell['workspace']) {
        foreach ([['platform.dashboard', 'Dashboard'], ['platform.accounts.index', 'Hotel accounts'], ['platform.plans.index', 'Plans'], ['platform.users.index', 'Logins'], ['platform.signins', 'Sign-ins'], ['platform.activity', 'Activity'], ['platform.settings', 'Settings']] as [$r, $l]) {
            $consoleLinks[] = ['url' => route($r), 'label' => $l];
        }
    }
@endphp
<aside class="sidebar" id="sidebar" aria-label="Menu">
    <div class="sb-search">
        <input type="search" id="sb-filter" placeholder="Search sections" aria-label="Search sections" autocomplete="off">
    </div>
    <nav class="sb-nav">
        <a class="sb-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}" data-sb-item data-sb-text="{{ mb_strtolower(\App\Support\T::get('home')) }}">
            <span class="lbl">{{ \App\Support\T::get('home') }}</span>
        </a>

        @if (count($consoleLinks))
            <div class="sb-title">Platform console</div>
            @foreach ($consoleLinks as $c)
                <a class="sb-link {{ $cur === $c['url'] ? 'active' : '' }}" href="{{ $c['url'] }}" data-sb-item data-sb-text="{{ mb_strtolower($c['label']) }}">
                    <span class="lbl">{{ $c['label'] }}</span>
                </a>
            @endforeach
        @endif

        @if (count($nav))
            <div class="sb-title">Sections</div>
        @endif
        @foreach ($nav as $m)
            @php
                $active = $cur === $m['url'] || str_starts_with($cur, url('/m/' . $m['key']));
                foreach ($m['features'] as $f) {
                    if ($cur === $f['url']) {
                        $active = true;
                    }
                }
                $hay = mb_strtolower($m['label'] . ' ' . implode(' ', array_column($m['features'], 'label')));
            @endphp
            @if (count($m['features']))
                <details class="sb-group {{ $active ? 'active' : '' }}" @if ($active) open @endif data-sb-item data-sb-text="{{ $hay }}">
                    <summary>
                        <span class="lbl">{{ $m['label'] }}</span>
                        <span class="cnt">{{ $m['count'] }}</span>
                    </summary>
                    <div class="sb-sub">
                        <a href="{{ $m['url'] }}" class="{{ $cur === $m['url'] ? 'active' : '' }}">{{ $m['label'] }} - overview</a>
                        @foreach ($m['features'] as $f)
                            <a href="{{ $f['url'] }}" class="{{ $cur === $f['url'] ? 'active' : '' }}">{{ $f['label'] }}@if (!$f['built'])<i class="soon" title="Arrives in sub-phase {{ $m['phase'] ?? '' }}"></i>@endif</a>
                        @endforeach
                    </div>
                </details>
            @else
                <a class="sb-link {{ $active ? 'active' : '' }}" href="{{ $m['url'] }}" data-sb-item data-sb-text="{{ $hay }}">
                    <span class="lbl">{{ $m['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>
</aside>
