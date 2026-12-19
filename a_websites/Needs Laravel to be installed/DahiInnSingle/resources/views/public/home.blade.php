{{-- Dahiinn P1.S1 ID-0059 LOCKED R1 --}}
@extends('layouts.public')

@section('title', 'Hotel management in the cloud')

@section('content')
<section class="hero">
    <h1>Run your hotel, your chain or your group from one place</h1>
    <p class="lead">Dahiinn is a hotel management platform in the cloud: rooms, front desk, kitchen, stores, accounts and people, in your language and your time zone.</p>
    <a class="btn btn-primary btn-lg" href="{{ route('public.register') }}">Start Trial</a>
    <p class="muted" style="margin-top:10px">{{ $trialDays }} days free, counted from the day you register.</p>
</section>

<section id="features" class="section">
    <h2>Key features</h2>
    <div class="features">
        @foreach ($features as $feature)
            <div class="card">
                <h3>{{ $feature['title'] ?? '' }}</h3>
                <p class="muted">{{ $feature['text'] ?? '' }}</p>
            </div>
        @endforeach
    </div>
</section>

<section id="guide" class="section">
    <h2>Operating guide and demo downloads</h2>
    <p>New to Dahiinn? Read the step-by-step guide in plain English, download it as a file, try the demo hotel, or download the demo people (with their roles) and the demo staff register as spreadsheets.</p>
    <p>
        <a class="btn btn-primary" href="{{ route('public.guide') }}">Read the operating guide</a>
        <a class="btn" href="{{ route('public.guide.file') }}">Download the guide</a>
        @if (app(\App\Services\DemoCloneService::class)->templateAccountId())
            <a class="btn" href="{{ route('demo') }}">Try the demo hotel</a>
            <a class="btn" href="{{ route('public.demo.people') }}">Download demo people (CSV)</a>
            <a class="btn" href="{{ route('public.demo.staff') }}">Download demo staff (CSV)</a>
        @endif
    </p>
</section>
<section id="plans" class="section">
    <h2>Plans</h2>
    <div class="plans">
        @forelse ($plans as $plan)
            <div class="card plan">
                <h3>{{ $plan->name }}</h3>
                <div class="price">{{ \App\Support\Money::format((int) $plan->price_minor, (string) $plan->currency_code) }} <span class="muted" style="font-size:.9rem;font-weight:500">/ {{ $plan->billing_period }}</span></div>
                @if ($plan->description)
                    <p class="muted">{{ $plan->description }}</p>
                @endif
                <ul class="ticks">
                    @foreach (($plan->features['highlights'] ?? []) as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                    <li>Properties: {{ $plan->max_properties ?? 'unlimited' }}</li>
                    <li>Rooms: {{ $plan->max_rooms ?? 'unlimited' }}</li>
                    <li>Users: {{ $plan->max_users ?? 'unlimited' }}</li>
                </ul>
                <a class="btn btn-primary" href="{{ route('public.register', ['plan' => $plan->code]) }}">Start Trial</a>
            </div>
        @empty
            <p class="muted">The plans will appear here as soon as the platform owner publishes them.</p>
        @endforelse
    </div>
</section>
@endsection
