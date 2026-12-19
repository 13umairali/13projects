{{-- Dahiinn P2.S4 ID-0019 LOCKED R2 --}}
@php
    $hs = $rec->data['status'] ?? 'open';
    $mine = (string) $rec->created_by === (string) auth()->id();
@endphp
@if ($can['edit'])
<div class="card" style="margin-top:14px">
    <h3>Status: {{ $hs === 'open' ? 'Open: waiting for the next shift' : 'Acknowledged' }}</h3>
    @if ($hs === 'open')
        @if ($mine)
            <p class="muted">The next shift must acknowledge this handover: the person who wrote it cannot.</p>
        @else
            <form method="POST" action="{{ route('front_desk.handover.ack', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">I have read it: acknowledge</button></form>
        @endif
    @else
        <p class="muted">Acknowledged by {{ $rec->data['acknowledged_by'] ?? '-' }} on {{ str_replace('T', ' ', (string) ($rec->data['acknowledged_on'] ?? '-')) }}.</p>
    @endif
</div>
@endif
