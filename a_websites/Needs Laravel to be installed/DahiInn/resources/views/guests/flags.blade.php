{{-- Dahiinn P2.S3 ID-0012 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Blacklist and VIP')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'guests']) }}">Guests &amp; CRM</a></div>
        <h1>Blacklist / VIP</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('guests') }}">Guest Register</a></div>
</div>
@if ($canEdit)
<form method="POST" action="{{ route('guests.flags.save') }}" class="card" style="margin-bottom:14px">
    @csrf
    <div class="form-grid">
        <div class="field"><label for="guest">Guest</label>
            <select id="guest" name="guest" required><option value="">Choose</option>@foreach ($guests as $id => $t)<option value="{{ $id }}" @selected(old('guest') === (string) $id)>{{ $t }}</option>@endforeach</select></div>
        <div class="field"><label for="status">Set status to</label>
            <select id="status" name="status">
                <option value="vip">VIP</option>
                @if ($canBlacklist)<option value="blacklisted">Blacklisted (a manager decision)</option>@endif
                <option value="normal">Normal (clear the status)</option>
            </select></div>
        <div class="field"><label for="reason">Reason (needed for a blacklist)</label><input type="text" id="reason" name="reason" maxlength="190" value="{{ old('reason') }}"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Save</button></div>
    @if (!$canBlacklist)<p class="muted">Only a manager may blacklist a guest or lift a blacklist.</p>@endif
    <p class="muted">The guest list shows the first 500 guests by name. A blacklisted guest cannot get a new reservation.</p>
</form>
@endif
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Guest</th><th>Status</th><th>Reason</th><th>Since</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td><a href="{{ route('records.show', ['register' => 'guests', 'id' => $r['id']]) }}">{{ $r['name'] }}</a></td><td>{{ $r['status'] === 'vip' ? 'VIP' : 'Blacklisted' }}</td><td>{{ $r['reason'] ?: '-' }}</td><td>{{ $r['on'] ?: '-' }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No VIP or blacklisted guests.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
