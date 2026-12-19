{{-- Dahiinn P5.S3 ID-0010 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'expected';
    $trip = !empty($rec->data['trip']) ? \App\Models\Record::query()->where('register', 'trips')->find($rec->data['trip']) : null;
    $rates = \App\Models\Record::query()->where('register', 'transport_rates')->get()->filter(fn ($r) => ($r->data['service'] ?? '') === 'airport_pickup' && ($r->data['active'] ?? true) !== false)->values();
@endphp
<div class="card" style="margin-top:14px">
    <h3>This pickup is {{ str_replace('_', ' ', $st) }}</h3>
    @if ($trip)<p>Trip: <a href="{{ route('records.show', ['register' => 'trips', 'id' => $trip->id]) }}">{{ $trip->title }}</a> ({{ $trip->data['status'] ?? '' }})</p>@endif
    @if (in_array($st, ['expected', 'landed'], true) && ($can['edit'] ?? false))
        @if (!$trip)
            <form method="POST" action="{{ route('transport.pickup.do', ['id' => $rec->id, 'do' => 'trip']) }}" class="inline">@csrf
                <select name="rate" aria-label="Price list"><option value="">No price list</option>@foreach ($rates as $r)<option value="{{ $r->id }}">{{ $r->title }}</option>@endforeach</select>
                <button class="btn btn-primary" type="submit">Make the trip</button></form>
        @endif
        @if ($st === 'expected')
            <form method="POST" action="{{ route('transport.pickup.do', ['id' => $rec->id, 'do' => 'landed']) }}" class="inline">@csrf<button class="btn" type="submit">Flight has landed</button></form>
        @endif
        <form method="POST" action="{{ route('transport.pickup.do', ['id' => $rec->id, 'do' => 'no_show']) }}" class="inline">@csrf<button class="btn" type="submit" data-confirm="Mark as no-show?">No-show</button></form>
        <form method="POST" action="{{ route('transport.pickup.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel this pickup?">Cancel the pickup</button></form>
    @endif
    <p class="muted">"Make the trip" creates an airport pickup trip for the arrival time. Choose a vehicle and a driver on that trip. Completing the trip marks this pickup as met.</p>
</div>
