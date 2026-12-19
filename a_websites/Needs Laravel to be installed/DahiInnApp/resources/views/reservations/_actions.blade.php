{{-- Dahiinn P2.S5 ID-0015 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? '';
    $canEdit = $can['edit'] ?? false;
@endphp
@if ($canEdit)
<div class="card" style="margin-top:14px">
    <h3>Status: {{ ucfirst(str_replace('_', '-', $st)) }}</h3>
    @if ($st === 'tentative')
        <form method="POST" action="{{ route('reservations.confirm', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Confirm the booking</button></form>
    @endif
    @if (in_array($st, ['tentative', 'confirmed'], true))
        <form method="POST" action="{{ route('reservations.cancel', ['id' => $rec->id]) }}" class="toolbar" style="margin-top:10px">
            @csrf
            <div class="grow"><label for="reason">Reason for cancelling</label><input type="text" id="reason" name="reason" maxlength="190" required></div>
            <div><button class="btn btn-danger" type="submit" data-confirm="Cancel this reservation?">Cancel the reservation</button></div>
        </form>
        <form method="POST" action="{{ route('reservations.no_show', ['id' => $rec->id]) }}" class="inline" style="margin-top:10px">@csrf<button class="btn" type="submit" data-confirm="Record this guest as a no-show?">Guest did not arrive (no-show)</button></form>
    @endif
    @if ($st === 'confirmed')
        <p style="margin-top:10px"><a class="btn btn-primary" href="{{ route('front_desk.check_in.form', ['id' => $rec->id]) }}">Check in</a></p>
    @endif
    @if ($st === 'checked_in')
        <p class="muted">In room {{ app(\App\Services\RecordService::class)->titleOf('rooms', $rec->data['room'] ?? null) }}, arrived {{ str_replace('T', ' ', (string) ($rec->data['arrived_at'] ?? '')) }}.</p>
        <a class="btn btn-primary" href="{{ route('front_desk.check_out.form', ['id' => $rec->id]) }}">Check out</a>
        <a class="btn" href="{{ route('front_desk.move.form', ['id' => $rec->id]) }}">Move room</a>
    @endif
    @if ($st === 'checked_out')
        <p class="muted">Left on {{ str_replace('T', ' ', (string) ($rec->data['departed_at'] ?? '')) }}.</p>
    @endif
    @if (in_array($st, ['confirmed', 'checked_in', 'checked_out'], true))
        <p style="margin-top:10px">
            <a class="btn" href="{{ route('billing.folio.open', ['id' => $rec->id]) }}">Guest folio</a>
            @if (in_array($st, ['confirmed', 'checked_in'], true))<a class="btn" href="{{ route('records.create', ['register' => 'deposits', 'f' => ['reservation' => $rec->id]]) }}">Take a deposit</a>@endif
        </p>
    @endif
    @if (in_array($st, ['cancelled', 'no_show'], true))
        <p class="muted">Cancelled on {{ $rec->data['cancelled_on'] ?? '-' }}: {{ $rec->data['cancel_reason'] ?? '' }}</p>
        <form method="POST" action="{{ route('reservations.reinstate', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn" type="submit">Reinstate (needs a free room)</button></form>
    @endif
</div>
@endif
