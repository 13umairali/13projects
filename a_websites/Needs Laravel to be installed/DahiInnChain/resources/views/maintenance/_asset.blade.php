{{-- Dahiinn P5.S4 ID-0011 LOCKED R1 --}}
@php
    $svc = app(\App\Services\MaintenanceService::class);
    $today = app(\App\Services\FrontDeskService::class)->today(auth()->user());
    $state = $svc->warrantyState($rec, $today);
    $hist = $svc->historyOf($rec);
    $cur = app(\App\Services\RecordService::class)->currency();
    $total = 0;
    foreach ($hist as $h) { $total += (int) ($h->data['cost'] ?? 0); }
@endphp
<div class="card" style="margin-top:14px">
    <h3>Warranty: {{ ['none' => 'no warranty date', 'active' => 'valid', 'ending' => 'ends soon', 'expired' => 'ended'][$state] }}@if ($state !== 'none') ({{ $rec->data['warranty_until'] ?? '' }})@endif</h3>
    <h4>Work history ({{ count($hist) }}), total cost {{ \App\Support\Money::format($total, $cur) }}</h4>
    @forelse ($hist as $h)
        <div><a href="{{ route('records.show', ['register' => 'work_orders', 'id' => $h->id]) }}">{{ $h->data['number'] ?? '' }}</a> - {{ $h->data['title'] ?? '' }} - {{ str_replace('_', ' ', (string) ($h->data['status'] ?? '')) }}, reported {{ $h->data['reported_on'] ?? '' }}</div>
    @empty
        <p class="muted">No work orders yet.</p>
    @endforelse
    <p class="muted">Raise a work order from Work Orders and choose this asset.</p>
</div>
