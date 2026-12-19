{{-- Dahiinn P5.S3 ID-0009 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'requested';
    $cur = app(\App\Services\RecordService::class)->currency();
    $price = (int) ($rec->data['price'] ?? 0);
    $res = !empty($rec->data['reservation']) ? \App\Models\Record::query()->where('register', 'reservations')->find($rec->data['reservation']) : null;
@endphp
<div class="card" style="margin-top:14px">
    <h3>This trip is {{ $st }}</h3>
    @if ($price > 0)<p>Price {{ \App\Support\Money::format($price, $cur) }}@if (!empty($rec->data['charged'])) - charged to the guest folio @endif</p>@endif
    @if ($st === 'requested')<p class="muted">Edit the trip and choose a vehicle and a driver. It becomes "assigned" by itself.</p>@endif
    @if ($st === 'assigned' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('transport.trip.do', ['id' => $rec->id, 'do' => 'start']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Start the trip</button></form>
    @endif
    @if ($st === 'started' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('transport.trip.do', ['id' => $rec->id, 'do' => 'complete']) }}" class="inline">@csrf
            <input type="text" name="km" placeholder="Real km" size="8" aria-label="Real distance in km">
            <input type="text" name="price" placeholder="Price (optional)" size="12" aria-label="Price">
            <button class="btn btn-primary" type="submit">Complete the trip</button></form>
        <p class="muted">Without a price, the price list (base + per km x km) is used.</p>
    @endif
    @if (in_array($st, ['requested', 'assigned'], true) && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('transport.trip.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<input type="text" name="reason" placeholder="Reason (needed)" size="24" maxlength="190"><button class="btn btn-danger" type="submit">Cancel the trip</button></form>
    @endif
    @if ($st === 'completed' && $res && empty($rec->data['charged']) && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('transport.trip.do', ['id' => $rec->id, 'do' => 'charge']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit" data-confirm="Charge this trip to the guest folio?">Charge to the guest folio</button></form>
    @endif
    @if ($st === 'cancelled' && !empty($rec->data['cancel_reason']))<p>Reason: {{ $rec->data['cancel_reason'] }}</p>@endif
    <p class="muted">A vehicle and a driver cannot be on two trips less than 2 hours apart. Charging needs a guest who is in the hotel (reservation checked in).</p>
</div>
