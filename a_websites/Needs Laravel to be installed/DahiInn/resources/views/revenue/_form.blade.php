{{-- Dahiinn P7.S2 ID-0010 LOCKED R3 --}}
<form method="GET" action="{{ $action }}" class="card" style="margin-bottom:14px">
    <div class="grid">
        @if (!empty($types))
        <div><label for="room_type">Room type</label>
            <select id="room_type" name="room_type">@if (!empty($allTypes))<option value="">All room types</option>@endif
                @foreach ($types as $t)<option value="{{ $t->id }}" {{ $type === (string) $t->id ? 'selected' : '' }}>{{ $t->title }}</option>@endforeach
            </select></div>
        @endif
        <div><label for="from">From date</label><input id="from" type="date" name="from" value="{{ $from }}" required></div>
        <div><label for="days">Days (up to {{ $max }})</label><input id="days" name="days" value="{{ $days }}" required></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
