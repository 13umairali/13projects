{{-- Dahiinn P8.S10 ID-0010 LOCKED R2 --}}
@extends('layouts.public')

@section('title', 'Sign in')

@section('content')
<div class="narrow">
    <nav class="tabs" aria-label="Sign in or demo">
        <a href="{{ route('login') }}" class="active" aria-current="page">Sign in</a>
        <a href="{{ route('demo') }}">Demo hotel</a>
    </nav>
    <h1>Sign in</h1>
    <form method="POST" action="{{ route('login.attempt') }}" class="card">
        @csrf
        <div class="field">
            <label for="login">User ID, e-mail or phone</label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" autocomplete="username" autofocus required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this computer</label>
        </div>
        <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
    <p class="muted" style="margin-top:12px">No account yet? <a href="{{ route('public.register') }}">Start your free trial</a>. Want to look around first? Open the <a href="{{ route('demo') }}">Demo hotel</a> tab.</p>
</div>
@endsection
