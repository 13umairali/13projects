{{-- Dahiinn P2.S4 ID-0014 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Check in')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('front_desk.check_in') }}">Check-in</a></div>
        <h1>Check in {{ $d['guest_name'] ?? '' }} <span class="muted">{{ $d['number'] ?? '' }}</span></h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('records.show', ['register' => 'reservations', 'id' => $rec->id]) }}">Reservation</a></div>
</div>
<form method="POST" action="{{ route('front_desk.check_in.save', ['id' => $rec->id]) }}" class="card">
    @csrf
    <p class="muted">{{ $type }}, {{ $d['check_in'] ?? '' }} to {{ $d['check_out'] ?? '' }}, {{ (int) ($d['adults'] ?? 0) }} adult(s), {{ (int) ($d['children'] ?? 0) }} child(ren).</p>
    <div class="form-grid">
        <div class="field"><label for="room">Room</label>
            <select id="room" name="room" required>
                <option value="">Choose a room</option>
                @foreach ($rooms as $rid => $room)
                    <option value="{{ $rid }}" @selected(old('room') === (string) $rid) @disabled(!$room['usable'])>{{ $room['number'] }} - {{ $room['occupied'] ? 'occupied' : str_replace('_', ' ', $room['status']) }}</option>
                @endforeach
            </select>@error('room')<div class="muted">{{ $message }}</div>@enderror</div>
    </div>
    @if ($canOverride)<p><label><input type="checkbox" name="allow_dirty" value="1"> Manager approval: give a room that is not clean yet</label></p>@endif
    <h3>Registration card</h3>
    @include('front_desk._card_fields', ['d' => $d, 'nationality' => $nationality, 'hasStoredId' => $hasStoredId])
    <div class="savebar"><button class="btn btn-primary" type="submit">Check in and save the card</button></div>
</form>
@endsection
