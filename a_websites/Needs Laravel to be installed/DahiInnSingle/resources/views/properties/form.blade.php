{{-- Dahiinn P1.S1 ID-0064 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $property ? 'Edit property' : 'Add property')

@section('content')
<h1>{{ $property ? 'Edit property: ' . $property->name : 'Add property' }}</h1>

<form method="POST" action="{{ $property ? route('properties.update', $property->id) : route('properties.store') }}" class="card">
    @csrf
    @if ($property)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="field">
            <label for="code">Code</label>
            <input type="text" id="code" name="code" value="{{ old('code', $property?->code) }}" maxlength="30" required>
            <div class="hint">Short and unique in your account, for example LHR1.</div>
        </div>
        <div class="field span-2">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $property?->name) }}" maxlength="120" required>
        </div>

        <div class="field">
            <label for="country_code">Country</label>
            <select id="country_code" name="country_code" data-autofill="country" required>
                <option value="">Choose...</option>
                @foreach ($countries as $c)
                    <option value="{{ $c->code }}" data-currency="{{ $c->currency_code }}" data-tz="{{ $c->default_timezone }}" @selected(old('country_code', $property?->country_code) === $c->code)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="city">City</label>
            <input type="text" id="city" name="city" value="{{ old('city', $property?->city) }}" maxlength="80" required>
        </div>
        <div class="field">
            <label for="region">Region / cluster</label>
            <input type="text" id="region" name="region" value="{{ old('region', $regionName) }}" maxlength="80">
            <div class="hint">Optional, for example "North region".</div>
        </div>

        <div class="field span-2">
            <label for="address_line1">Address</label>
            <input type="text" id="address_line1" name="address_line1" value="{{ old('address_line1', $property?->address_line1) }}" maxlength="160" required>
        </div>
        <div class="field">
            <label for="address_line2">Address line 2</label>
            <input type="text" id="address_line2" name="address_line2" value="{{ old('address_line2', $property?->address_line2) }}" maxlength="160">
        </div>

        <div class="field">
            <label for="state">State / province</label>
            <input type="text" id="state" name="state" value="{{ old('state', $property?->state) }}" maxlength="80">
        </div>
        <div class="field">
            <label for="postal_code">Postal code</label>
            <input type="text" id="postal_code" name="postal_code" value="{{ old('postal_code', $property?->postal_code) }}" maxlength="20">
        </div>
        <div class="field">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $property?->phone) }}" maxlength="40">
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $property?->email) }}" maxlength="190">
        </div>
        <div class="field">
            <label for="currency_code">Currency (3 letters)</label>
            <input type="text" id="currency_code" name="currency_code" value="{{ old('currency_code', $property?->currency_code) }}" maxlength="3" required data-fill-currency>
        </div>
        <div class="field">
            <label for="timezone">Time zone</label>
            <select id="timezone" name="timezone" required data-fill-timezone>
                <option value="">Choose...</option>
                @foreach ($timezones as $tz)
                    <option value="{{ $tz }}" @selected(old('timezone', $property?->timezone) === $tz)>{{ $tz }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="language">Language</label>
            <select id="language" name="language" required>
                @foreach ($languages as $l)
                    <option value="{{ $l->code }}" @selected(old('language', $property?->language ?? 'en') === $l->code)>{{ $l->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="tax_country">Tax country</label>
            <select id="tax_country" name="tax_country">
                <option value="">Same as country</option>
                @foreach ($countries as $c)
                    <option value="{{ $c->code }}" @selected(old('tax_country', $property?->tax_country) === $c->code)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="star_rating">Star rating</label>
            <input type="number" id="star_rating" name="star_rating" value="{{ old('star_rating', $property?->star_rating) }}" min="1" max="5">
        </div>

        <div class="field">
            <label for="declared_rooms">Number of rooms</label>
            <input type="number" id="declared_rooms" name="declared_rooms" value="{{ old('declared_rooms', $property?->declared_rooms ?? 0) }}" min="0" max="10000">
            <div class="hint">Counts against the plan limit until real room records exist (sub-phase 2.1).</div>
        </div>
        <div class="field">
            <label for="monogram">Monogram (1 to 4 letters)</label>
            <input type="text" id="monogram" name="monogram" value="{{ old('monogram', $property?->monogram) }}" maxlength="4">
            <div class="hint">Printed on documents when there is no logo.</div>
        </div>
    </div>

    <div style="margin-top:8px">
        <button class="btn btn-primary" type="submit">{{ $property ? 'Save changes' : 'Add property' }}</button>
        <a class="btn btn-ghost" href="{{ route('properties.index') }}">Cancel</a>
    </div>
</form>

@if ($property)
    @php
        $groups = [
            'outlets' => ['title' => 'Outlets', 'hint' => 'Restaurant, spa, banquet hall ...', 'rows' => $outlets],
            'departments' => ['title' => 'Departments', 'hint' => 'Front office, housekeeping ...', 'rows' => $departments],
            'stores' => ['title' => 'Stores', 'hint' => 'Main store, kitchen store, minibar store ...', 'rows' => $stores],
        ];
    @endphp

    <h2>Structure of this property</h2>
    <div class="grid cols-3">
        @foreach ($groups as $type => $group)
            <div class="card">
                <h3>{{ $group['title'] }}</h3>
                <p class="muted">{{ $group['hint'] }}</p>

                @forelse ($group['rows'] as $row)
                    <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:6px">
                        <span>{{ $row->code }} - {{ $row->name }}</span>
                        <form class="inline" method="POST" action="{{ route('structure.destroy', [$type, $row->id]) }}" onsubmit="return confirm('Remove this entry?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                        </form>
                    </div>
                @empty
                    <p class="muted">Nothing added yet.</p>
                @endforelse

                <form method="POST" action="{{ route('structure.store', [$property->id, $type]) }}" style="margin-top:10px">
                    @csrf
                    <div class="field"><input type="text" name="code" placeholder="Code" maxlength="30" required></div>
                    <div class="field"><input type="text" name="name" placeholder="Name" maxlength="100" required></div>
                    <div class="field"><input type="text" name="kind" placeholder="Kind (optional)" maxlength="30"></div>
                    <button class="btn btn-sm" type="submit">Add</button>
                </form>
            </div>
        @endforeach
    </div>
@else
    <p class="muted" style="margin-top:14px">Save the property first. Then you can add its outlets, departments and stores here.</p>
@endif
@endsection
