{{-- Dahiinn P11.S5 ID-0061 LOCKED R1 --}}
@extends('layouts.app')

@section('title', \App\Support\T::get('home'))
@section('is_home', '1')

@section('content')
@php
    $side = (($ui['layout'] ?? 'tiles') === 'sidebar');
    $who = auth()->user();
@endphp

<div class="home-head {{ $side ? 'hero' : '' }}">
    <div>
        @if ($side)
            <h1>{{ \App\Support\T::get('welcome') }}, {{ $who->name }}</h1>
            <p class="muted" style="margin:0">{{ \App\Support\Shell::data()['title'] }}</p>
        @else
            <h1>{{ \App\Support\T::get('home') }}</h1>
        @endif
    </div>
</div>

@if (! $side)
    {{-- TILE VIEW: one plain colour, writing only --}}
    @if (count($tiles))
        <div class="home-grid">
            @foreach ($tiles as $t)
                <a class="home-tile" href="{{ $t['url'] }}"><span class="name">{{ $t['label'] }}</span></a>
            @endforeach
        </div>
    @else
        <div class="card">
            <p>No section is available for you yet. Ask your manager to give you access. Owners can switch sections on in Settings.</p>
        </div>
    @endif
@endif

@if ($account)
    <div class="grid cols-3" style="margin-top:18px">
        <div class="card stat">
            <div class="num">{{ $properties->count() }}</div>
            <div class="label">Properties you can see</div>
        </div>
        @if (! \App\Support\Edition::isOwnUse())
        <div class="card stat">
            <div class="num">{{ $account->plan ? $account->plan->name : '-' }}</div>
            <div class="label">Plan</div>
        </div>
        <div class="card stat">
            <div class="num">{{ $account->trial_ends_at ? app(\App\Services\FormatService::class)->date($account->trial_ends_at, auth()->user()) : '-' }}</div>
            <div class="label">Trial ends</div>
        </div>
        @endif
    </div>
@endif

@if ($side)
    {{-- WEB VIEW: a directory of sections with their sub-features, as a website would show it --}}
    <h2>Sections</h2>
    @if (count($tiles))
        <div class="sec-grid">
            @foreach ($tiles as $t)
                <section class="sec-card">
                    <h3><a href="{{ $t['url'] }}">{{ $t['label'] }}</a></h3>
                    @if (count($t['features']))
                        <ul>
                            @foreach (array_slice($t['features'], 0, 8) as $f)
                                <li><a href="{{ $f['url'] }}">{{ $f['label'] }}</a></li>
                            @endforeach
                        </ul>
                        @if (count($t['features']) > 8)
                            <a class="more" href="{{ $t['url'] }}">View all ({{ count($t['features']) }})</a>
                        @endif
                    @endif
                </section>
            @endforeach
        </div>
    @else
        <div class="card">
            <p>No section is available for you yet. Ask your manager to give you access. Owners can switch sections on in Settings.</p>
        </div>
    @endif
@endif

@if (! $account)
    <div class="card" style="margin-top:18px">
        <p>Your account is not linked to a hotel. The Network console (your hotels and earnings) opens in sub-phase 6.2.</p>
    </div>
@else
    @if ($usage && $limits && ! \App\Support\Edition::isOwnUse())
        <h2>Plan usage</h2>
        <div class="card">
            <dl class="facts">
                <dt>Properties</dt><dd>{{ $usage['properties'] }} of {{ $limits['properties'] ?? 'unlimited' }}</dd>
                <dt>Rooms (declared)</dt><dd>{{ $usage['rooms'] }} of {{ $limits['rooms'] ?? 'unlimited' }}</dd>
                <dt>Users</dt><dd>{{ $usage['users'] }} of {{ $limits['users'] ?? 'unlimited' }}</dd>
            </dl>
        </div>
    @endif

    <h2>Your properties</h2>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Code</th><th>Name</th><th>City</th><th>Currency</th><th>Time zone</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($properties as $property)
                <tr>
                    <td>{{ $property->code }}</td>
                    <td>{{ $property->name }}</td>
                    <td>{{ $property->city }}{{ $property->country_code ? ', ' . $property->country_code : '' }}</td>
                    <td>{{ $property->currency_code }}</td>
                    <td>{{ $property->timezone }}</td>
                    <td><span class="badge badge-{{ $property->status }}">{{ $property->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No property is assigned to you yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif
@if (\App\Support\Edition::isOwnUse())
    @php $lic = app(\App\Services\LicenseService::class)->status(false); @endphp
    <div style="border:1px solid rgba(128,128,128,.4); border-radius:12px; padding:14px 16px; margin:18px 0;">
        @if ($lic['trial'] && \App\Support\Edition::mode() === 'single')
            <strong>Trial copy: {{ $lic['days_left'] }} days left.</strong>
            After the trial the program stops. To get a registered copy for 365 days, ask for a registration code.<br>
        @endif
        <strong>Need help, or having any difficulty or problem? Please contact us:</strong><br>
        Phone / WhatsApp: <a href="tel:{{ config('edition.support_phone') }}">{{ config('edition.support_phone') }}</a>
        &nbsp;|&nbsp; E-mail: <a href="mailto:{{ config('edition.support_email') }}">{{ config('edition.support_email') }}</a>
        &nbsp;|&nbsp; <a href="{{ route('license.show') }}">Licence and registration</a>
    </div>
@endif
@endsection
