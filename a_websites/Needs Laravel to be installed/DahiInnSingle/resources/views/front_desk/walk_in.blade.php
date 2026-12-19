{{-- Dahiinn P2.S4 ID-0017 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Walk-in')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'front_desk']) }}">Front Desk</a></div>
        <h1>Walk-in guest</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('front_desk.arrivals') }}">Arrivals</a></div>
</div>
@if (!$ready)
    <div class="card"><p>Choose one property in the top bar first: a walk-in belongs to a single property.</p></div>
@elseif (!$canEdit)
    <div class="card"><p>Your role may look at this page but not check guests in.</p></div>
@else
<form method="POST" action="{{ route('front_desk.walk_in.save') }}" class="card">
    @csrf
    <p class="muted">One step: the reservation (arriving today, source Walk-in), the registration card and the check-in. A guest with the same e-mail in the Guest Register is linked to it.</p>
    <div class="form-grid">
        <div class="field"><label for="w_guest_name">Guest name</label><input type="text" id="w_guest_name" name="guest_name" maxlength="190" value="{{ old('guest_name') }}" required>@error('guest_name')<div class="muted">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" maxlength="25" value="{{ old('phone') }}">@error('phone')<div class="muted">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="email">E-mail</label><input type="email" id="email" name="email" maxlength="190" value="{{ old('email') }}">@error('email')<div class="muted">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="room">Room</label>
            <select id="room" name="room" required>
                <option value="">Choose a room</option>
                @foreach ($rooms as $rid => $room)
                    <option value="{{ $rid }}" @selected(old('room') === (string) $rid) @disabled(!$room['usable'])>{{ $room['number'] }} ({{ $types[$room['type']] ?? '-' }}) - {{ $room['occupied'] ? 'occupied' : str_replace('_', ' ', $room['status']) }}</option>
                @endforeach
            </select>@error('room')<div class="muted">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="rate_plan">Rate plan</label>
            <select id="rate_plan" name="rate_plan"><option value="">No plan (base rate)</option>@foreach ($plans as $id => $t)<option value="{{ $id }}" @selected(old('rate_plan') === (string) $id)>{{ $t }}</option>@endforeach</select></div>
        <div class="field"><label for="check_out">Check-out date (arrival is today, {{ $today }})</label><input type="date" id="check_out" name="check_out" value="{{ old('check_out') }}" required>@error('check_out')<div class="muted">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="adults">Adults</label><input type="number" id="adults" name="adults" min="1" max="20" value="{{ old('adults', 1) }}" required>@error('adults')<div class="muted">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="children">Children</label><input type="number" id="children" name="children" min="0" max="20" value="{{ old('children', 0) }}"></div>
    </div>
    @if ($canOverride)<p><label><input type="checkbox" name="allow_dirty" value="1"> Manager approval: give a room that is not clean yet</label></p>@endif
    <h3>Registration card</h3>
    @include('front_desk._card_fields', ['d' => [], 'nationality' => '', 'hasStoredId' => false])
    <div class="savebar"><button class="btn btn-primary" type="submit">Book and check in</button></div>
</form>
@endif
@endsection
