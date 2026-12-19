{{-- Dahiinn P2.S4 ID-0016 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Room move')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('front_desk.room_move') }}">Room Move</a></div>
        <h1>Move {{ $d['guest_name'] ?? '' }} <span class="muted">{{ $d['number'] ?? '' }}</span></h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('records.show', ['register' => 'reservations', 'id' => $rec->id]) }}">Reservation</a></div>
</div>
<form method="POST" action="{{ route('front_desk.move.save', ['id' => $rec->id]) }}" class="card">
    @csrf
    <p class="muted">Now in room {{ $current ?: '-' }}. The price does not change when the room type changes. The old room becomes dirty.</p>
    <div class="form-grid">
        <div class="field"><label for="room">New room</label>
            <select id="room" name="room" required>
                <option value="">Choose a room</option>
                @foreach ($rooms as $rid => $room)
                    <option value="{{ $rid }}" @selected(old('room') === (string) $rid) @disabled(!$room['usable'])>{{ $room['number'] }} ({{ $types[$room['type']] ?? '-' }}) - {{ $room['occupied'] ? 'occupied' : str_replace('_', ' ', $room['status']) }}</option>
                @endforeach
            </select>@error('room')<div class="muted">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="reason">Reason</label><input type="text" id="reason" name="reason" maxlength="190" value="{{ old('reason') }}" required>@error('reason')<div class="muted">{{ $message }}</div>@enderror</div>
    </div>
    @if ($canOverride)<p><label><input type="checkbox" name="allow_dirty" value="1"> Manager approval: use a room that is not clean yet</label></p>@endif
    @if (!empty($d['room_history']))
        <h3>Room history</h3>
        <ul>@foreach ($d['room_history'] as $h)<li>{{ $h['from'] ?? '' }}: room {{ $h['room'] ?? '' }} ({{ $h['reason'] ?? '' }})</li>@endforeach</ul>
    @endif
    <div class="savebar"><button class="btn btn-primary" type="submit">Move the guest</button></div>
</form>
@endsection
