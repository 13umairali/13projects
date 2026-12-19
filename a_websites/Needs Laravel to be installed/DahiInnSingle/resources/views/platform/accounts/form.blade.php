{{-- Dahiinn P1.S1 ID-0068 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $account ? 'Edit hotel account' : 'Add hotel account')

@section('content')
<h1>{{ $account ? 'Edit hotel account: ' . $account->name : 'Add hotel account' }}</h1>
@include('platform._nav', ['active' => 'accounts'])

<form method="POST" action="{{ $account ? route('platform.accounts.update', $account->id) : route('platform.accounts.store') }}" class="card">
    @csrf
    @if ($account)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="field span-2">
            <label for="name">Hotel or chain name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $account?->name) }}" maxlength="120" required>
            <div class="hint">Can be registered only once on the platform.</div>
        </div>
        <div class="field">
            <label for="account_type">Type</label>
            <select id="account_type" name="account_type" required>
                <option value="independent" @selected(old('account_type', $account?->account_type ?? 'independent') === 'independent')>Independent hotel</option>
                <option value="chain" @selected(old('account_type', $account?->account_type) === 'chain')>Chain / group</option>
            </select>
        </div>

        <div class="field span-2">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $account?->email) }}" maxlength="190" required>
            <div class="hint">Can be registered only once on the platform.</div>
        </div>
        <div class="field">
            <label for="phone">Contact number</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $account?->phone) }}" maxlength="40" required>
        </div>

        <div class="field">
            <label for="owner_name">Owner name</label>
            <input type="text" id="owner_name" name="owner_name" value="{{ old('owner_name', $account?->owner_name) }}" maxlength="120">
        </div>
        <div class="field">
            <label for="tax_number">Tax number</label>
            <input type="text" id="tax_number" name="tax_number" value="{{ old('tax_number', $account?->tax_number) }}" maxlength="60">
        </div>
        <div class="field">
            <label for="licence_number">Licence number</label>
            <input type="text" id="licence_number" name="licence_number" value="{{ old('licence_number', $account?->licence_number) }}" maxlength="60">
        </div>

        <div class="field">
            <label for="plan_id">Plan</label>
            <select id="plan_id" name="plan_id" required>
                @foreach ($plans as $p)
                    <option value="{{ $p->id }}" @selected(old('plan_id', $account?->plan_id) === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="hotel_type_preset">Hotel type (default feature set)</label>
            <select id="hotel_type_preset" name="hotel_type_preset" required>
                @foreach ($presets as $key => $label)
                    <option value="{{ $key }}" @selected(old('hotel_type_preset', $account?->hotel_type_preset ?? 'mid_level') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="hint">The feature tree that goes with it arrives in sub-phase 1.3.</div>
        </div>
        <div class="field">
            <label for="country_code">Country</label>
            <select id="country_code" name="country_code" data-autofill="country" required>
                <option value="">Choose...</option>
                @foreach ($countries as $c)
                    <option value="{{ $c->code }}" data-currency="{{ $c->currency_code }}" data-tz="{{ $c->default_timezone }}" @selected(old('country_code', $account?->country_code) === $c->code)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="reporting_currency">Reporting currency (3 letters)</label>
            <input type="text" id="reporting_currency" name="reporting_currency" value="{{ old('reporting_currency', $account?->reporting_currency ?? 'USD') }}" maxlength="3" required data-fill-currency>
        </div>
        <div class="field">
            <label for="default_timezone">Default time zone</label>
            <select id="default_timezone" name="default_timezone" required data-fill-timezone>
                <option value="">Choose...</option>
                @foreach ($timezones as $tz)
                    <option value="{{ $tz }}" @selected(old('default_timezone', $account?->default_timezone) === $tz)>{{ $tz }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="default_language">Default language</label>
            <select id="default_language" name="default_language" required>
                @foreach ($languages as $l)
                    <option value="{{ $l->code }}" @selected(old('default_language', $account?->default_language ?? 'en') === $l->code)>{{ $l->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if (! $account)
        <h2>First property</h2>
        <div class="form-grid">
            <div class="field span-2">
                <label for="first_property_name">Property name</label>
                <input type="text" id="first_property_name" name="first_property_name" value="{{ old('first_property_name') }}" maxlength="120">
                <div class="hint">Leave empty to use the hotel name.</div>
            </div>
            <div class="field">
                <label for="declared_rooms">Number of rooms</label>
                <input type="number" id="declared_rooms" name="declared_rooms" value="{{ old('declared_rooms', 0) }}" min="0" max="10000">
            </div>
            <div class="field">
                <label for="first_property_city">City</label>
                <input type="text" id="first_property_city" name="first_property_city" value="{{ old('first_property_city') }}" maxlength="80" required>
            </div>
            <div class="field span-2">
                <label for="first_property_address">Address</label>
                <input type="text" id="first_property_address" name="first_property_address" value="{{ old('first_property_address') }}" maxlength="160" required>
            </div>
        </div>
        <p class="muted">A hotel owner login is created with a temporary password that is shown once, right after saving. The trial starts today and uses the trial length from Settings.</p>
    @endif

    <div style="margin-top:8px">
        <button class="btn btn-primary" type="submit">{{ $account ? 'Save changes' : 'Create hotel account' }}</button>
        <a class="btn btn-ghost" href="{{ $account ? route('platform.accounts.show', $account->id) : route('platform.accounts.index') }}">Cancel</a>
    </div>
</form>
@endsection
