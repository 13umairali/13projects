{{-- Dahiinn P2.S4 ID-0013 LOCKED R2 --}}
{{-- Registration card fields shared by check-in and walk-in. Needs $d (defaults) and $nationality, $hasStoredId --}}
<div class="form-grid">
    <div class="field"><label for="guest_name">Guest name on the card</label><input type="text" id="guest_name" name="guest_name" maxlength="190" value="{{ old('guest_name', $d['guest_name'] ?? '') }}">@error('guest_name')<div class="muted">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="nationality">Nationality (2 letters, e.g. PK)</label><input type="text" id="nationality" name="nationality" maxlength="2" value="{{ old('nationality', $nationality ?? '') }}" required>@error('nationality')<div class="muted">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="id_type">ID type</label>
        <select id="id_type" name="id_type">@foreach (['passport' => 'Passport', 'national_id' => 'National ID', 'driving_licence' => 'Driving licence', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}" @selected(old('id_type') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="field"><label for="id_number">ID / passport number @if (!empty($hasStoredId))(leave empty to use the number kept in the guest profile)@endif</label><input type="text" id="id_number" name="id_number" maxlength="40" autocomplete="off" @if (empty($hasStoredId)) required @endif>@error('id_number')<div class="muted">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="purpose">Purpose of visit</label>
        <select id="purpose" name="purpose"><option value="">-</option>@foreach (['leisure' => 'Leisure', 'business' => 'Business', 'family' => 'Family or friends', 'medical' => 'Medical', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}" @selected(old('purpose') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="field"><label for="vehicle">Vehicle plate</label><input type="text" id="vehicle" name="vehicle" maxlength="190" value="{{ old('vehicle') }}"></div>
    <div class="field"><label for="address">Home address</label><textarea id="address" name="address" rows="2">{{ old('address') }}</textarea></div>
    <div class="field"><label for="companions">Accompanying guests (names)</label><textarea id="companions" name="companions" rows="2">{{ old('companions') }}</textarea></div>
    <div class="field"><label for="signed_name">Guest signature (the guest types their name)</label><input type="text" id="signed_name" name="signed_name" maxlength="190" value="{{ old('signed_name') }}" required>@error('signed_name')<div class="muted">{{ $message }}</div>@enderror</div>
</div>
