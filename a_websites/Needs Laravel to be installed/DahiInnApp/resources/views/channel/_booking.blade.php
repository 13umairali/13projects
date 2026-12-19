{{-- Dahiinn P7.S1 ID-0007 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'new';
    $res = !empty($rec->data['reservation']) ? \App\Models\Record::query()->where('register', 'reservations')->find($rec->data['reservation']) : null;
@endphp
<div class="card" style="margin-top:14px">
    <h3>This booking is {{ ['new' => 'waiting', 'booked' => 'booked in Dahiinn', 'cancelled' => 'cancelled', 'failed' => 'not booked'][$st] ?? $st }}</h3>
    @if (!empty($rec->data['message']))<p>{{ $rec->data['message'] }}</p>@endif
    @if ($res)<p>Reservation: <a href="{{ route('records.show', ['register' => 'reservations', 'id' => $res->id]) }}">{{ $res->data['number'] ?? '' }}</a> ({{ str_replace('_', '-', (string) ($res->data['status'] ?? '')) }})</p>@endif
    @if (($can['edit'] ?? false) && in_array($st, ['new', 'failed'], true))
        <form method="POST" action="{{ route('channel.booking.do', ['id' => $rec->id, 'do' => 'book']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">{{ $st === 'failed' ? 'Try again' : 'Make the reservation' }}</button></form>
    @endif
    @if (($can['edit'] ?? false) && $st !== 'cancelled')
        <form method="POST" action="{{ route('channel.booking.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline"><input type="text" name="note" placeholder="Reason (optional)" size="24" maxlength="190">@csrf<button class="btn btn-danger" type="submit" data-confirm="The channel cancelled this booking?">Channel cancelled it</button></form>
    @endif
    <p class="muted">The reservation is made by the normal reservation rules: it is refused when no room of the type is free for every night, so a channel booking cannot overbook the hotel.</p>
</div>
