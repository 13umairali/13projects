{{-- Dahiinn P8.S2 ID-0012 LOCKED R1 --}}
@php
    $svc = app(\App\Services\TransportService::class);
    $trips = $svc->tripsOf($rec, 'vehicle');
    $today = app(\App\Services\FrontDeskService::class)->today(auth()->user());
    $warn = [];
    foreach (['insurance_expiry' => 'Insurance', 'fitness_expiry' => 'Fitness certificate'] as $f => $label) {
        $d = (string) ($rec->data[$f] ?? '');
        if ($d !== '' && $d < $today) { $warn[] = $label . ' ended on ' . $d; }
    }
@endphp
<div class="card" style="margin-top:14px">
    <h3>Coming trips ({{ count($trips) }})</h3>
    @foreach ($warn as $w)<p style="color:var(--warn)">{{ $w }}</p>@endforeach
    @forelse ($trips as $t)
        <div><a href="{{ route('records.show', ['register' => 'trips', 'id' => $t->id]) }}">{{ $t->data['number'] ?? '' }}</a> - {{ $t->data['date'] ?? '' }} {{ $t->data['time'] ?? '' }} - {{ $t->data['passenger'] ?? '' }} ({{ $t->data['status'] ?? '' }})</div>
    @empty
        <p class="muted">No trip planned.</p>
    @endforelse
</div>
