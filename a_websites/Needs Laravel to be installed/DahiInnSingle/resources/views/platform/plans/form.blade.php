{{-- Dahiinn P1.S1 ID-0072 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $plan ? 'Edit plan' : 'Add plan')

@section('content')
<h1>{{ $plan ? 'Edit plan: ' . $plan->name : 'Add plan' }}</h1>
@include('platform._nav', ['active' => 'plans'])

<form method="POST" action="{{ $plan ? route('platform.plans.update', $plan->id) : route('platform.plans.store') }}" class="card">
    @csrf
    @if ($plan)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="field">
            <label for="code">Code</label>
            <input type="text" id="code" name="code" value="{{ old('code', $plan?->code) }}" maxlength="40" required>
            <div class="hint">Letters, digits, dash. Used in links, for example starter.</div>
        </div>
        <div class="field">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $plan?->name) }}" maxlength="80" required>
        </div>
        <div class="field">
            <label for="sort_order">Order on the front page</label>
            <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $plan?->sort_order ?? 0) }}" min="0" max="999">
        </div>

        <div class="field span-3">
            <label for="description">Short description</label>
            <input type="text" id="description" name="description" value="{{ old('description', $plan?->description) }}" maxlength="500">
        </div>

        <div class="field">
            <label for="price">Price</label>
            <input type="text" id="price" name="price" value="{{ old('price', $plan ? \App\Support\Money::fromMinor((int) $plan->price_minor, (string) $plan->currency_code) : '') }}" required>
            <div class="hint">For example 49.00. Stored as whole minor units, never as a fraction.</div>
        </div>
        <div class="field">
            <label for="currency_code">Currency (3 letters)</label>
            <input type="text" id="currency_code" name="currency_code" value="{{ old('currency_code', $plan?->currency_code ?? 'USD') }}" maxlength="3" required>
        </div>
        <div class="field">
            <label for="billing_period">Billing period</label>
            <select id="billing_period" name="billing_period" required>
                <option value="monthly" @selected(old('billing_period', $plan?->billing_period ?? 'monthly') === 'monthly')>Monthly</option>
                <option value="yearly" @selected(old('billing_period', $plan?->billing_period) === 'yearly')>Yearly</option>
            </select>
        </div>

        <div class="field">
            <label for="max_properties">Max properties</label>
            <input type="number" id="max_properties" name="max_properties" value="{{ old('max_properties', $plan?->max_properties) }}" min="0">
            <div class="hint">Empty means unlimited.</div>
        </div>
        <div class="field">
            <label for="max_rooms">Max rooms</label>
            <input type="number" id="max_rooms" name="max_rooms" value="{{ old('max_rooms', $plan?->max_rooms) }}" min="0">
        </div>
        <div class="field">
            <label for="max_users">Max users</label>
            <input type="number" id="max_users" name="max_users" value="{{ old('max_users', $plan?->max_users) }}" min="0">
        </div>

        <div class="field">
            <label for="max_channels">Max channels</label>
            <input type="number" id="max_channels" name="max_channels" value="{{ old('max_channels', $plan?->max_channels) }}" min="0">
        </div>
        <div class="field">
            <label for="trial_days">Trial days for this plan</label>
            <input type="number" id="trial_days" name="trial_days" value="{{ old('trial_days', $plan?->trial_days) }}" min="0" max="3650">
            <div class="hint">Empty means the platform default from Settings.</div>
        </div>
        <div class="field">
            <label>Visibility</label>
            <input type="hidden" name="is_active" value="0">
            <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan ? $plan->is_active : true))> Active (can be chosen)</label>
            <input type="hidden" name="is_public" value="0">
            <label class="check"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $plan ? $plan->is_public : true))> Show on the front page</label>
        </div>

        <div class="field span-3">
            <label for="highlights">Highlights (one per line, shown as a list on the front page)</label>
            <textarea id="highlights" name="highlights">{{ old('highlights', $plan ? implode("\n", $plan->features['highlights'] ?? []) : '') }}</textarea>
        </div>
    </div>

    <button class="btn btn-primary" type="submit">{{ $plan ? 'Save plan' : 'Add plan' }}</button>
    <a class="btn btn-ghost" href="{{ route('platform.plans.index') }}">Cancel</a>
</form>
@endsection
