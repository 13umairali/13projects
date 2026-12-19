{{-- Dahiinn P8.S10 ID-0011 LOCKED R2 --}}
@extends('layouts.public')

@section('title', 'Demo hotel')

@section('content')
<div class="narrow" style="max-width:760px">
    <nav class="tabs" aria-label="Sign in or demo">
        <a href="{{ route('login') }}">Sign in</a>
        <a href="{{ route('demo') }}" class="active" aria-current="page">Demo hotel</a>
    </nav>
    <h1>Demo hotel</h1>
    <div class="alert alert-warn" role="note"><strong>DEMO HOTEL - reset to default after {{ $hours }} hours.</strong> Everything you see is made-up sample data.</div>

    @if (!$enabled)
        <div class="card"><p>The demo hotel is switched off at the moment. Please come back later, or <a href="{{ route('public.register') }}">start your free trial</a>.</p></div>
    @elseif (!$ready)
        <div class="card"><p>The demo hotel is not ready yet. Please come back later.</p></div>
    @else
        <div class="card">
            <p>You get your <strong>own private copy</strong> of the hotel, with its rooms, guests, bills, staff and charts. Change anything you like: nobody else sees your changes. {{ $hours }} hours after your first change the copy is deleted and your next visit starts with a fresh one.</p>
            @if ($mine)
                <p class="muted">Your private copy is ready{{ $mine->expires_at ? ' and will be restored on '.date('d M Y H:i', strtotime((string) $mine->expires_at)) : '' }}.</p>
            @else
                <p class="muted">Preparing your copy takes about half a minute the first time. Please wait after you press a button.</p>
            @endif
            <h2 style="font-size:1.05rem;margin:14px 0 8px">Enter as</h2>
            <div class="form-grid">
                @foreach ($people as $p)
                    <form method="POST" action="{{ route('demo.enter') }}" class="field">
                        @csrf
                        <input type="hidden" name="who" value="{{ $p['id'] }}">
                        <button class="btn btn-ghost" type="submit" style="width:100%;text-align:start">
                            <strong>{{ $p['name'] }}</strong><br><span class="muted">{{ ucwords(str_replace('_', ' ', (string) $p['role_key'])) }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif
    <p class="muted" style="margin-top:12px">Your own hotel is never touched by the demo. <a href="{{ route('public.register') }}">Start your free trial</a>.</p>
</div>
@endsection
