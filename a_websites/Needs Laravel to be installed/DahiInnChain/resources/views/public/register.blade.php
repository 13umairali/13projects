{{-- Dahiinn P1.S1 ID-0060 LOCKED R1 --}}
@extends('layouts.public')

@section('title', 'Start your trial')

@section('content')
<div class="narrow-wide">
    <h1>Start your {{ $trialDays }}-day trial</h1>
    <p class="muted">Tell us about your hotel. The hotel name and the e-mail can be registered only once.</p>

    @if ($result)
        <div class="card" style="margin-bottom:16px">
            <h3>Good news: these details are available</h3>
            <dl class="facts">
                <dt>Hotel name</dt><dd>{{ $result['name'] }}</dd>
                <dt>Web address</dt><dd><code>{{ $result['url'] }}</code></dd>
                <dt>On a laptop</dt><dd><code>{{ $result['local_url'] }}</code></dd>
                <dt>E-mail</dt><dd>{{ $result['email'] }}</dd>
                <dt>Contact number</dt><dd>{{ $result['phone'] }}</dd>
                @if ($result['discount'] > 0)
                    <dt>Discount</dt><dd><span class="badge badge-active">{{ $result['discount'] }}% registration discount applies</span></dd>
                @endif
            </dl>
            <p class="alert alert-warn" style="margin-top:12px">Creating the account from this page (verification documents and plan choice) opens in sub-phase 6.1. Nothing has been saved yet, and the name and e-mail are not reserved. Until then the platform owner creates new hotel accounts.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('public.register.check') }}" class="card">
        @csrf
        <input type="hidden" name="plan" value="{{ $plan }}">

        <div class="field">
            <label for="hotel_name">Name of hotel</label>
            <input type="text" id="hotel_name" name="hotel_name" value="{{ old('hotel_name') }}" maxlength="120" required data-slug-source>
            <div class="hint">Your hotel web address: <code id="url-preview" data-pattern="{{ $urlPattern }}">{{ $urlPattern }}</code></div>
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="190" required>
            @if ($discountDomain !== '')
                <div class="hint">{{ $discountPercent }}% discount when you register with a {{ $discountDomain }} address (DahiMail).</div>
            @endif
        </div>

        <div class="field">
            <label for="phone">Contact number</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" maxlength="40" required>
        </div>

        <button class="btn btn-primary" type="submit">Check availability</button>
    </form>
</div>
@endsection
