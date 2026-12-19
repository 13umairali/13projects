{{-- Dahiinn P8.S2 ID-0011 LOCKED R1 --}}
@php
    $svc = app(\App\Services\TransportService::class);
    $trips = $svc->tripsOf($rec, 'driver');
    $today = app(\App\Services\FrontDeskService::class)->today(auth()->user());
    $expired = (string) ($rec->data['license_expiry'] ?? '') < $today;
@endphp
<div class="card" style="margin-top:14px">
    <h3>Coming trips ({{ count($trips) }})</h3>
    @if ($expired)<p style="color:var(--warn)">The licence ended on {{ $rec->data['license_expiry'] ?? '' }}. Renew it before the driver goes on a trip.</p>@endif
    @forelse ($trips as $t)
        <div><a href="{{ route('records.show', ['register' => 'trips', 'id' => $t->id]) }}">{{ $t->data['number'] ?? '' }}</a> - {{ $t->data['date'] ?? '' }} {{ $t->data['time'] ?? '' }} - {{ $t->data['passenger'] ?? '' }} ({{ $t->data['status'] ?? '' }})</div>
    @empty
        <p class="muted">No trip planned.</p>
    @endforelse
</div>
