{{-- Dahiinn P1.S2 ID-0041 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $person ? 'Edit person' : 'Add person')

@section('content')
<div class="head">
    <h1>{{ $person ? 'Edit ' . $person->name : 'Add person' }}</h1>
</div>

@if (count($roles) === 0)
    <div class="alert alert-warn">You may not give any role. Only people ranked below you can be created, and only inside your own reach.</div>
@else
<form method="POST" action="{{ $person ? route('access.users.update', $person->id) : route('access.users.store') }}" class="card">
    @csrf
    @if ($person)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="field">
            <label for="user_code">User ID</label>
            @if ($person)
                <input type="text" id="user_code" value="{{ $person->user_code }}" disabled>
                <div class="hint">The User ID cannot be changed.</div>
            @else
                <input type="text" id="user_code" name="user_code" value="{{ old('user_code') }}" maxlength="40" required placeholder="e.g. isb.reception2">
                <div class="hint">3 to 40 letters, digits, dots, dashes or underscores. The person signs in with it.</div>
            @endif
        </div>
        <div class="field">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $person ? $person->name : '') }}" maxlength="120" required>
        </div>
        <div class="field">
            <label for="role_key">Role</label>
            <select id="role_key" name="role_key" data-role-select data-scopes='@json($roleScopes)' required>
                @foreach ($roles as $key => $def)
                    <option value="{{ $key }}" @selected(old('role_key', $person ? $person->role_key : '') === $key)>{{ $def['label'] }}</option>
                @endforeach
            </select>
            <div class="hint">Only roles ranked below yours are listed.</div>
        </div>
        <div class="field">
            <label for="email">E-mail (optional)</label>
            <input type="email" id="email" name="email" value="{{ old('email', $person ? $person->email : '') }}" maxlength="190">
        </div>
        <div class="field">
            <label for="phone">Phone (optional)</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $person ? $person->phone : '') }}" maxlength="40">
        </div>

        <div class="field" data-show-for="property">
            <label for="home_property_id">Property</label>
            <select id="home_property_id" name="home_property_id">
                <option value="">- choose -</option>
                @foreach ($properties as $p)
                    <option value="{{ $p->id }}" @selected(old('home_property_id', $person ? $person->home_property_id : '') === (string) $p->id)>{{ $p->name }}{{ $p->city ? ' - ' . $p->city : '' }}</option>
                @endforeach
            </select>
            <div class="hint">The one property this person works in.</div>
        </div>

        <div class="field span-3" data-show-for="properties">
            <label>Properties</label>
            <div class="checks">
                @foreach ($properties as $p)
                    <label class="check">
                        <input type="checkbox" name="property_ids[]" value="{{ $p->id }}" @checked(in_array((string) $p->id, array_map('strval', (array) old('property_ids', $selectedIds)), true))>
                        {{ $p->name }}{{ $p->city ? ' - ' . $p->city : '' }}
                    </label>
                @endforeach
            </div>
            <div class="hint">This role works in several properties: tick every one.</div>
        </div>

        <div class="field span-3" data-show-for="account">
            <div class="hint">This role covers the whole chain. No property is chosen.</div>
        </div>
    </div>

    @if (!$person)
        <p class="muted">The system makes a temporary password and shows it once after you save. The person must choose his own password at the first sign-in.</p>
    @endif

    <button class="btn btn-primary" type="submit">{{ $person ? 'Save' : 'Create person' }}</button>
    <a class="btn btn-ghost" href="{{ route('access.users.index') }}">Cancel</a>
</form>
@endif
@endsection
