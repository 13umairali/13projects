{{-- Dahiinn P2.S5 ID-0012 LOCKED R1 --}}
@php $ds = $rec->data['status'] ?? 'held'; @endphp
<div class="card" style="margin-top:14px">
    <h3>Status: {{ ['held' => 'Held', 'applied' => 'Applied to the guest folio', 'refunded' => 'Refunded'][$ds] ?? $ds }}</h3>
    @if ($ds === 'held')
        @if ($can['edit'] ?? false)<form method="POST" action="{{ route('billing.deposit.apply', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Apply to the guest folio</button></form>@endif
        @if ($can['approve'] ?? false)<form method="POST" action="{{ route('billing.deposit.refund', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn" type="submit" data-confirm="Mark this deposit as refunded to the guest?">Refund to the guest (manager)</button></form>@endif
        <p class="muted">Apply it when the reservation is confirmed or the guest is in-house: it becomes a payment (method Deposit) in window A.</p>
    @elseif ($ds === 'applied')
        <p class="muted">Applied on {{ $rec->data['applied_on'] ?? '-' }}.@if (!empty($rec->data['folio'])) <a href="{{ route('records.show', ['register' => 'folios', 'id' => $rec->data['folio']]) }}">Open the folio</a>@endif</p>
    @else
        <p class="muted">Refunded on {{ $rec->data['refunded_on'] ?? '-' }}.</p>
    @endif
</div>
