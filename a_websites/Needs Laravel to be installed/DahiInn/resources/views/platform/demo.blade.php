{{-- Dahiinn P8.S10 ID-0013 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Demo hotel')

@section('content')
<h1>Demo hotel</h1>
@include('platform._nav', ['active' => 'demo'])

<p class="muted">Visitors reach the demo through the Demo tab on the Login page. Each visitor gets a private copy of "Meridian Grand Hotel". The copy is deleted {{ $hours }} hours after the visitor's first change and a fresh one is made at the next visit.</p>

@unless ($built)
    <div class="alert alert-warn">The demo hotel has not been built yet. Run <code>php artisan Dahiinn:demo-hotel</code> in the project folder.</div>
@endunless

<form method="POST" action="{{ route('platform.demo.update') }}" class="card">
    @csrf
    @method('PUT')
    <div class="form-grid">
        <div class="field">
            <label for="enabled">Demo hotel</label>
            <select id="enabled" name="enabled">
                <option value="on" @selected(old('enabled', $enabled) === 'on')>On</option>
                <option value="off" @selected(old('enabled', $enabled) === 'off')>Off (the Demo tab says it is switched off)</option>
            </select>
        </div>
        <div class="field">
            <label for="max_copies">Most private copies at the same time</label>
            <input type="number" id="max_copies" name="max_copies" min="1" max="200" value="{{ old('max_copies', $max) }}" required>
        </div>
        <div class="field">
            <label for="reset_hours">Hours from the first change until the copy is restored</label>
            <input type="number" id="reset_hours" name="reset_hours" min="1" max="168" value="{{ old('reset_hours', $hours) }}" required>
        </div>
    </div>
    <button class="btn btn-primary" type="submit">Save</button>
</form>

<h2 style="margin-top:20px">Private copies now ({{ count($rows) }})</h2>
<form method="POST" action="{{ route('platform.demo.purge') }}" style="display:inline" data-confirm="Remove the finished copies now?">@csrf<input type="hidden" name="what" value="expired"><button class="btn btn-ghost" type="submit">Remove finished copies</button></form>
<form method="POST" action="{{ route('platform.demo.purge') }}" style="display:inline" data-confirm="Remove EVERY private copy? Visitors inside a copy will get a fresh one.">@csrf<input type="hidden" name="what" value="all"><button class="btn btn-ghost" type="submit">Remove all copies</button></form>

@if (count($rows))
    <div class="table-wrap" style="margin-top:12px">
        <table class="table">
            <thead><tr><th>Copy</th><th>Created</th><th>Last seen</th><th>First change</th><th>Restores on</th><th>Restored</th><th>Visitor address</th><th></th></tr></thead>
            <tbody>
            @foreach ($rows as $r)
                <tr>
                    <td>{{ $r->hotel_name ?? $r->tag }}</td>
                    <td>{{ $r->created_at }}</td>
                    <td>{{ $r->last_seen_at }}</td>
                    <td>{{ $r->first_edit_at ?: 'not yet' }}</td>
                    <td>{{ $r->expires_at ?: '-' }}</td>
                    <td>{{ $r->restored_count }}</td>
                    <td>{{ $r->ip }}</td>
                    <td>
                        <form method="POST" action="{{ route('platform.demo.purge') }}" data-confirm="Remove this copy?">@csrf<input type="hidden" name="what" value="one"><input type="hidden" name="account" value="{{ $r->hotel_account_id }}"><button class="btn btn-ghost" type="submit">Remove</button></form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@else
    <p class="muted" style="margin-top:12px">No visitor has a private copy at the moment.</p>
@endif

<p class="muted" style="margin-top:16px">The copies also appear in the Hotels list with the name "Meridian Grand Hotel (demo ...)". The audit log keeps its rows (it is a tamper-proof chain), so it grows a little with every demo change.</p>
@endsection
