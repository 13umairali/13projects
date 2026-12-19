{{-- Dahiinn P3.S5 ID-0012 LOCKED R2 --}}
@php
    $svc = app(\App\Services\PurchasingService::class);
    $st = $rec->data['status'] ?? 'draft';
    $lines = $svc->lines($rec);
    $cur = app(\App\Services\RecordService::class)->currency();
    $itemNames = \App\Models\Record::query()->where('register', 'inv_items')->pluck('title', 'id')->all();
    $items = \App\Models\Record::query()->where('register', 'inv_items')->where('property_id', $rec->property_id)->orderBy('title')->get()->filter(fn ($i) => ($i->data['active'] ?? true) !== false);
    $labels = ['draft' => 'Draft', 'submitted' => 'Waiting for approval', 'approved' => 'Approved', 'partial' => 'Partly received', 'received' => 'Received', 'cancelled' => 'Cancelled'];
@endphp
<div class="card" style="margin-top:14px">
    <h3>Order {{ $rec->data['number'] ?? '' }} - {{ $labels[$st] ?? $st }}</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Item</th><th class="right">Quantity</th><th class="right">Unit price</th><th class="right">Line total</th><th class="right">Received</th><th class="right">Returned</th><th></th></tr></thead>
            <tbody>
            @forelse ($lines as $l)
                <tr>
                    <td>{{ $itemNames[$l->data['item']] ?? '-' }}</td><td class="right">{{ $l->data['quantity'] }}</td>
                    <td class="right">{{ \App\Support\Money::format((int) $l->data['unit_price'], $cur) }}</td>
                    <td class="right">{{ \App\Support\Money::format((int) $l->data['quantity'] * (int) $l->data['unit_price'], $cur) }}</td>
                    <td class="right">{{ $l->data['received'] ?? 0 }}</td><td class="right">{{ $l->data['returned'] ?? 0 }}</td>
                    <td class="right">@if (in_array($st, ['partial', 'received'], true) && ($can['approve'] ?? false) && (int) ($l->data['received'] ?? 0) > (int) ($l->data['returned'] ?? 0))<form method="POST" action="{{ route('purchasing.return', ['id' => $l->id]) }}" class="inline">@csrf<input type="number" name="quantity" min="1" value="1" aria-label="Quantity to return" style="width:70px"><select name="reason" aria-label="Reason"><option value="damaged">Damaged</option><option value="wrong_item">Wrong item</option><option value="expired">Expired</option><option value="other">Other</option></select><button class="btn" type="submit" data-confirm="Send these goods back to the supplier?">Return</button></form>@endif @if ($st === 'draft' && ($can['edit'] ?? false))<form method="POST" action="{{ route('purchasing.line.remove', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Remove</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No lines yet.</td></tr>
            @endforelse
            <tr><td colspan="3" class="right"><strong>Total</strong></td><td class="right"><strong>{{ \App\Support\Money::format($svc->total($rec), $cur) }}</strong></td><td colspan="3"></td></tr>
            </tbody>
        </table>
    </div>
    @if ($st === 'draft' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('purchasing.order.line', ['id' => $rec->id]) }}" class="inline" style="margin-top:10px">
            @csrf
            <select name="item" required aria-label="Item"><option value="">Item</option>@foreach ($items as $i)<option value="{{ $i->id }}">{{ $i->title }}</option>@endforeach</select>
            <input type="number" name="quantity" min="1" value="1" required aria-label="Quantity">
            <input type="text" name="price" placeholder="Unit price" required aria-label="Unit price">
            <button class="btn" type="submit">Add line</button>
        </form>
    @endif
    <div style="margin-top:12px">
        @if ($st === 'draft' && ($can['edit'] ?? false))
            <form method="POST" action="{{ route('purchasing.order.submit', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Send for approval</button></form>
        @endif
        @if ($st === 'submitted' && ($can['approve'] ?? false))
            <form method="POST" action="{{ route('purchasing.order.approve', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Approve</button></form>
        @endif
        @if (in_array($st, ['approved', 'partial'], true) && ($can['add'] ?? false))
            <a class="btn btn-primary" href="{{ route('purchasing.receipt', ['po' => $rec->id]) }}">Receive goods</a>
        @endif
        @if (in_array($st, ['submitted', 'approved'], true) && ($can['edit'] ?? false))
            <form method="POST" action="{{ route('purchasing.order.back', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn" type="submit">Send back to draft</button></form>
        @endif
        @if (in_array($st, ['draft', 'submitted', 'approved'], true) && ($can['edit'] ?? false))
            <form method="POST" action="{{ route('purchasing.order.cancel', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel this order?">Cancel the order</button></form>
        @endif
    </div>
    @if (!empty($rec->data['ack_on']))<p class="muted">The supplier confirmed this order on {{ $rec->data['ack_on'] }}@if (!empty($rec->data['ack_note'])): {{ $rec->data['ack_note'] }}@endif .</p>@endif
    <p class="muted">A draft can be changed; once it is sent for approval it is fixed. Goods received go into the stock of the delivery store.</p>
</div>
