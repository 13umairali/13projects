{{-- Dahiinn P8.S6 ID-0013 LOCKED R1 --}}
{{-- Dahiinn P8.S6 ID-0038 LOCKED R9 --}}
@extends('layouts.app')

@section('title', 'Settings')

@section('content')
@php
    $curScope = $isAccount ? 'account' : 'property';
    $where = ['default' => 'built-in default', 'preset' => 'hotel-type preset', 'platform' => 'platform default', 'account' => 'set for the chain', 'region' => 'set for the region', 'property' => 'set for this property'];
@endphp
<div class="head">
    <h1>Settings</h1>
</div>

@php $chartsOpen = false; try { $chartsOpen = app(\App\Services\ChartService::class)->visibleTo(auth()->user()); } catch (\Throwable $e) { $chartsOpen = false; } @endphp
<div class="card" style="margin-bottom:14px">
    <div class="inline" style="justify-content:space-between;align-items:center">
        <div><strong>Charts &amp; Power BI</strong><div class="muted small">Dashboards, the Chart Gallery and charts for every section. Switch charts and chart types on or off in the Charts group below; the colour theme is in the Look group.</div></div>
        @if ($chartsOpen)<a class="btn" href="{{ route('charts.hub') }}">Open Charts &amp; Power BI</a>@else<span class="muted small">Switched off or not available</span>@endif
    </div>
</div>

@if (!$canEdit)
    <div class="alert alert-warn">You can look at these settings, but you may not change them.</div>
@endif
@if ($errors->any())
    <div class="alert alert-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="GET" action="{{ route('settings.index') }}" class="toolbar">
    <div class="field" style="min-width:320px">
        <label for="scope-pick">Settings for</label>
        <select id="scope-pick" name="scope" data-autosubmit>
            @foreach ($choices as $value => $c)
                <option value="{{ $value }}" @selected($scopeValue === (string) $value)>{{ $c['label'] }}</option>
            @endforeach
        </select>
    </div>
    <noscript><button class="btn" type="submit">Show</button></noscript>
</form>
<p class="muted">Order of inheritance: platform, then the chain, then the property. A lower level may change a value unless head office has locked it.</p>

<div class="card" style="margin-bottom:16px">
    <h2 style="margin-top:0">Hotel type</h2>
    <p>The tree below follows <strong>{{ $presets[$preset] ?? $preset }}</strong> until somebody changes it. These are starting points: please check them against how your hotel really works.</p>
    @if ($canEdit)
        <div class="toolbar">
            <form method="POST" action="{{ route('settings.update') }}" class="inline">
                @csrf
                @method('PUT')
                <input type="hidden" name="scope" value="{{ $scopeValue }}">
                <input type="hidden" name="action" value="preset">
                <label for="preset" class="sr-only">Hotel type</label>
                <select id="preset" name="preset">
                    @foreach ($presets as $k => $label)
                        <option value="{{ $k }}" @selected($preset === $k)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn" type="submit" data-confirm="Replace the ticks of this place with the standard list of the chosen hotel type?">Apply this hotel type</button>
            </form>
            <form method="POST" action="{{ route('settings.update') }}" class="inline">
                @csrf
                @method('PUT')
                <input type="hidden" name="scope" value="{{ $scopeValue }}">
                <input type="hidden" name="action" value="default">
                <button class="btn" type="submit" data-confirm="Restore the default feature set of {{ $presets[$preset] ?? $preset }}? Your own ticks here will be replaced.">Default</button>
            </form>
        </div>
    @endif
</div>

<form method="POST" action="{{ route('settings.update') }}" id="settings-form">
    @csrf
    @method('PUT')
    <input type="hidden" name="scope" value="{{ $scopeValue }}">
    <input type="hidden" name="action" value="save">

    <h2>Sections and sub-features</h2>
    <p class="muted">Tick what this {{ $isAccount ? 'chain' : 'property' }} uses. Only ticked sections appear on Home, and only for people whose role and plan allow them.@if ($mayLock) With "Lock for properties" you stop properties from changing a section.@endif</p>

    <div class="tree">
        @foreach ($tree as $mkey => $m)
            @php
                $st = $state[$mkey];
                $lockedAbove = $st['locked'] && $st['lockedBy'] !== $curScope;
                $off = !$canEdit || $lockedAbove;
            @endphp
            <div class="card tree-mod" data-module>
                <div class="tree-head">
                    <label class="check">
                        <input type="checkbox" data-all @disabled($off) aria-label="{{ \App\Support\T::module($mkey) }}">
                        <strong>{{ \App\Support\T::module($mkey) }}</strong>
                    </label>
                    @if ($lockedAbove)
                        <span class="badge badge-pending">locked by head office</span>
                    @elseif ($st['locked'])
                        <span class="badge badge-pending">locked for properties</span>
                    @endif
                </div>
                <div class="tree-feats">
                    @foreach (\App\Support\Modules::features($mkey) as $fk => $label)
                        <label class="check small">
                            <input type="checkbox" name="f[{{ $mkey }}][]" value="{{ $fk }}" @checked(in_array($fk, $st['keys'], true)) @disabled($off)>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($mayLock)
                    <label class="check small tree-lock">
                        <input type="checkbox" name="lock[{{ $mkey }}]" value="1" @checked($st['locked'] && $st['lockedBy'] === 'account')>
                        <span>Lock for properties</span>
                    </label>
                @endif
            </div>
        @endforeach
    </div>

    <h2>System options</h2>
    <div class="opt-grid">
        @foreach ($groups as $gname => $list)
            <div class="card">
                <h3>{{ $gname }}</h3>
                @foreach ($list as $name => $o)
                    @php
                        $e = $options[$name];
                        $lockedAbove = $e['locked'] && $e['lockedBy'] !== $curScope;
                        $off = !$canEdit || $lockedAbove;
                    @endphp
                    <div class="field">
                        <label for="o-{{ $name }}">{{ $o['label'] }}</label>
                        @if ($o['type'] === 'choice')
                            <select id="o-{{ $name }}" name="o[{{ $name }}]" @disabled($off)>
                                @foreach ($o['choices'] as $cv => $cl)
                                    <option value="{{ $cv }}" @selected((string) $e['value'] === (string) $cv)>{{ $cl }}</option>
                                @endforeach
                            </select>
                        @elseif ($o['type'] === 'number')
                            <input type="number" id="o-{{ $name }}" name="o[{{ $name }}]" value="{{ $e['value'] }}" min="{{ $o['min'] }}" max="{{ $o['max'] }}" @disabled($off)>
                        @elseif ($o['type'] === 'language')
                            <select id="o-{{ $name }}" name="o[{{ $name }}]" @disabled($off)>
                                @foreach ($languages as $l)
                                    <option value="{{ $l->code }}" @selected($e['value'] === $l->code)>{{ $l->native_name }} ({{ $l->name }})</option>
                                @endforeach
                            </select>
                        @elseif ($o['type'] === 'timezone')
                            <select id="o-{{ $name }}" name="o[{{ $name }}]" @disabled($off)>
                                @foreach ($timezones as $tz)
                                    <option value="{{ $tz }}" @selected($e['value'] === $tz)>{{ $tz }}</option>
                                @endforeach
                            </select>
                        @endif
                        <div class="hint">
                            {{ $where[$e['source']] ?? $e['source'] }}@if ($lockedAbove) - locked by head office @elseif ($e['locked']) - locked for properties @endif
                            @if (!empty($o['hint']))<br>{{ $o['hint'] }}@endif
                        </div>
                        @if ($mayLock)
                            <label class="check small"><input type="checkbox" name="olock[{{ $name }}]" value="1" @checked($e['locked'] && $e['lockedBy'] === 'account')> <span>Lock for properties</span></label>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach

        <div class="card">
            <h3>Your plan</h3>
            <dl class="facts">
                <dt>Plan</dt><dd>{{ $info['plan_name'] ?? '-' }}</dd>
                <dt>Sections</dt><dd>{{ $info['modules'] === null ? 'every section' : count($info['modules']) . ' sections' }}</dd>
                <dt>Help assistant</dt><dd>{{ $info['ai'] ? 'included' : 'not included' }}</dd>
            </dl>
            <p class="muted small" style="margin:8px 0 0">A section that the plan does not include never shows on Home, even when it is ticked here.</p>
        </div>
    </div>

    @if ($canEdit)
        <div class="savebar">
            <button class="btn btn-primary btn-lg" type="submit">Save settings</button>
        </div>
    @endif
</form>
@endsection
