{{-- Dahiinn P3.S1 ID-0012 LOCKED R3 --}}
@php
    $ls = $rec->data['status'] ?? 'received';
    $names = ['received' => 'Received', 'in_process' => 'In process', 'ready' => 'Ready', 'delivered' => 'Delivered'];
    $nextName = ['received' => 'Start the wash', 'in_process' => 'Mark ready', 'ready' => 'Deliver to the guest or the store'][$ls] ?? null;
@endphp
@if ($can['edit'] ?? false)
<div class="card" style="margin-top:14px">
    <h3>Status: {{ $names[$ls] ?? $ls }}</h3>
    @if ($nextName)
        <form method="POST" action="{{ route('housekeeping.laundry.advance', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">{{ $nextName }}</button></form>
        @if (($rec->data['kind'] ?? '') === 'guest')<p class="muted">A guest order with an amount is charged to the guest folio when it is delivered.</p>@endif
    @else
        <p class="muted">Delivered. @if (!empty($rec->data['charged'])) Charged to the guest folio. @endif</p>
    @endif
</div>
@endif
