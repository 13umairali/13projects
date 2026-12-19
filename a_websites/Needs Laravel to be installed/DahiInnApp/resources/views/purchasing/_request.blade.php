{{-- Dahiinn P3.S3 ID-0013 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'open';
    $suppliers = \App\Models\Record::query()->where('register', 'suppliers')->orderBy('title')->get()->filter(fn ($s) => ($s->data['active'] ?? true) !== false);
@endphp
<div class="card" style="margin-top:14px">
    <h3>Status: {{ ucfirst($st) }}</h3>
    @if ($st === 'open')
        @if ($can['approve'] ?? false)
            <form method="POST" action="{{ route('purchasing.request.approve', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Approve</button></form>
            <form method="POST" action="{{ route('purchasing.request.reject', ['id' => $rec->id]) }}" class="inline">@csrf<input type="text" name="reason" placeholder="Reason" maxlength="190" required aria-label="Reason for rejecting"><button class="btn btn-danger" type="submit">Reject</button></form>
        @else
            <p class="muted">Waiting for a purchasing manager to decide.</p>
        @endif
    @elseif ($st === 'approved' && ($can['add'] ?? false))
        <form method="POST" action="{{ route('purchasing.request.order', ['id' => $rec->id]) }}" class="inline">
            @csrf
            <select name="supplier" required aria-label="Supplier"><option value="">Choose a supplier</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->title }}</option>@endforeach</select>
            <button class="btn btn-primary" type="submit">Make a draft order</button>
        </form>
    @elseif ($st === 'ordered' && !empty($rec->data['po']))
        <p><a href="{{ route('records.show', ['register' => 'purchase_orders', 'id' => $rec->data['po']]) }}">Open the order</a></p>
    @elseif ($st === 'rejected')
        <p class="muted">Rejected: {{ $rec->data['decision_note'] ?? '' }}</p>
    @endif
</div>
