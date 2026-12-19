{{-- Dahiinn P1.S2 ID-0039 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Change Password')

@section('content')
<div class="narrow-wide">
    <h1>Change Password</h1>

    @if ($forced)
        <div class="alert alert-warn">Your password was set by someone else. Choose your own password now. You can use nothing else until you do.</div>
    @endif

    <form method="POST" action="{{ route('account.password.update') }}" class="card">
        @csrf
        @method('PUT')
        <div class="field">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required autofocus>
        </div>
        <div class="field">
            <label for="password">New password</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required>
            <div class="hint">{{ $hint }}</div>
        </div>
        <div class="field">
            <label for="password_confirmation">New password again</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="btn btn-primary" type="submit">Save new password</button>
    </form>
    <p class="muted" style="margin-top:10px">When you save, your other sign-ins on other devices end. This one stays open.</p>
</div>
@endsection
