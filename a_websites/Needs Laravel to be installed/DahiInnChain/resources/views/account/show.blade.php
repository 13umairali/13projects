{{-- Dahiinn P1.S3 ID-0041 LOCKED R8 --}}
@extends('layouts.app')

@section('title', 'My Account')

@section('content')
<div class="head">
    <h1>My Account</h1>
    <a class="btn btn-primary" href="{{ route('account.password') }}">Change Password</a>
</div>

<div class="grid cols-2">
    <div class="card">
        <h2 style="margin-top:0">Who you are</h2>
        <dl class="facts">
            <dt>User ID</dt><dd><code>{{ $user->user_code }}</code></dd>
            <dt>Role</dt><dd>{{ $roleLabel }}</dd>
            <dt>Hotel</dt><dd>{{ $user->account ? $user->account->name : '-' }}</dd>
            <dt>Property</dt><dd>{{ $user->homeProperty ? $user->homeProperty->name : ($user->scope === 'account' ? 'The whole chain' : '-') }}</dd>
            <dt>Status</dt><dd><span class="badge badge-{{ $user->status }}">{{ $user->status }}</span></dd>
            <dt>Password changed</dt><dd>{{ $user->password_changed_at ? $user->password_changed_at->format('Y-m-d H:i') . ' UTC' : 'never (you still have the first password)' }}</dd>
            <dt>Last sign-in</dt><dd>{{ $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i') . ' UTC' : '-' }}</dd>
        </dl>
        <p class="muted" style="margin-top:12px">Your User ID, role and status are set by your manager. Only they can change them.</p>
    </div>

    <form method="POST" action="{{ route('account.update') }}" class="card">
        @csrf
        @method('PUT')
        <h2 style="margin-top:0">My details</h2>
        <div class="field">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required>
        </div>
        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="190">
        </div>
        <div class="field">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="40">
            <div class="hint">You can sign in with your User ID, your e-mail or your phone number.</div>
        </div>
        <div class="field">
            <label for="locale">Language</label>
            <select id="locale" name="locale">
                @foreach ($languages as $lang)
                    <option value="{{ $lang->code }}" @selected(old('locale', $user->locale) === $lang->code)>{{ $lang->native_name }} ({{ $lang->name }})</option>
                @endforeach
            </select>
            <div class="hint">The header and the Home tiles switch to your language at once. Other screens follow as they are translated; where a text is missing you see English. Arabic, Urdu, Persian, Pashto and Shahmukhi read right to left.</div>
        </div>
        <div class="field">
            <label for="timezone">Time zone</label>
            <select id="timezone" name="timezone">
                @foreach ($timezones as $tz)
                    <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="theme">Theme</label>
            <select id="theme" name="theme">
                @foreach (['auto' => 'Follow my device', 'light' => 'Light', 'dark' => 'Dark'] as $tv => $tl)
                    <option value="{{ $tv }}" @selected(old('theme', $user->theme ?: 'auto') === $tv)>{{ $tl }}</option>
                @endforeach
            </select>
            <div class="hint">The button beside your name in the header switches between light and dark quickly.</div>
        </div>
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
</div>

<h2>My recent sign-ins</h2>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time (UTC)</th><th>What happened</th><th>IP address</th><th>Browser</th><th>Device</th></tr></thead>
        <tbody>
        @forelse ($events as $e)
            <tr>
                <td class="nowrap">{{ $e->created_at }}</td>
                <td>{{ $eventNames[$e->event] ?? $e->event }}@if ($e->reason)<div class="muted">{{ $e->reason }}</div>@endif</td>
                <td>{{ $e->ip ?: '-' }}</td>
                <td>{{ $e->browser ?: '-' }} / {{ $e->os ?: '-' }}</td>
                <td>{{ $e->device ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Nothing recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted" style="margin-top:10px">If you see a sign-in here that was not you, change your password now and tell your manager.</p>
@endsection
