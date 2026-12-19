{{-- Dahiinn P3.S6 ID-0010 LOCKED R1 --}}
@php
    $svc = app(\App\Services\BanquetService::class);
    $cur = app(\App\Services\RecordService::class)->currency();
    $m = fn ($v) => \App\Support\Money::format((int) $v, $cur);
    $st = $rec->data['status'] ?? 'tentative';
    $live = in_array($st, ['tentative', 'confirmed'], true);
    $lines = $svc->lines($rec);
    $pays = $svc->payments($rec);
    $menu = \App\Models\Record::query()->where('register', 'menu_items')->orderBy('title')->get();
    $total = $svc->total($rec);
    $paid = $svc->paid($rec);
@endphp
<div class="card" style="margin-top:14px">
    <h3>Event {{ $rec->data['number'] ?? '' }} - {{ ucfirst($st) }}</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>What</th><th class="right">Qty</th><th class="right">Price</th><th class="right">Total</th><th></th></tr></thead>
            <tbody>
            <tr><td>Hall rent</td><td class="right">1</td><td class="right">{{ $m($rec->data['rent'] ?? 0) }}</td><td class="right">{{ $m($rec->data['rent'] ?? 0) }}</td><td></td></tr>
            @if ((int) ($rec->data['head_price'] ?? 0) > 0)
            <tr><td>Package, per guest</td><td class="right">{{ $rec->data['guests'] ?? 0 }}</td><td class="right">{{ $m($rec->data['head_price']) }}</td><td class="right">{{ $m((int) $rec->data['head_price'] * (int) ($rec->data['guests'] ?? 0)) }}</td><td></td></tr>
            @endif
            @foreach ($lines as $l)
            <tr>
                <td>{{ $l->data['description'] ?? '' }}</td><td class="right">{{ $l->data['quantity'] }}</td><td class="right">{{ $m($l->data['unit_price']) }}</td>
                <td class="right">{{ $m((int) $l->data['quantity'] * (int) $l->data['unit_price']) }}</td>
                <td class="right">@if ($live && ($can['edit'] ?? false))<form method="POST" action="{{ route('banquets.line.remove', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Remove</button></form>@endif</td>
            </tr>
            @endforeach
            <tr><td colspan="3" class="right"><strong>Total</strong></td><td class="right"><strong>{{ $m($total) }}</strong></td><td></td></tr>
            <tr><td colspan="3" class="right">Paid</td><td class="right">{{ $m($paid) }}</td><td></td></tr>
            <tr><td colspan="3" class="right"><strong>Balance</strong></td><td class="right"><strong>{{ $m($total - $paid) }}</strong></td><td></td></tr>
            </tbody>
        </table>
    </div>
    @if ($live && ($can['add'] ?? false))
    <form method="POST" action="{{ route('banquets.line', ['id' => $rec->id]) }}" class="inline" style="margin-top:10px">
        @csrf
        <select name="menu_item" aria-label="Dish"><option value="">Dish (or write below)</option>@foreach ($menu as $d)<option value="{{ $d->id }}">{{ $d->title }} - {{ $m($d->data['price'] ?? 0) }}</option>@endforeach</select>
        <input type="text" name="description" placeholder="Extra (decoration, sound...)" maxlength="120" aria-label="Extra">
        <input type="number" name="quantity" min="1" value="1" aria-label="Quantity" style="width:80px">
        <input type="text" name="price" placeholder="Unit price" size="9" aria-label="Unit price">
        <button class="btn" type="submit">Add to the event</button>
    </form>
    @endif
    @if ($st !== 'cancelled' && ($can['add'] ?? false) && $total - $paid > 0)
    <form method="POST" action="{{ route('banquets.pay', ['id' => $rec->id]) }}" class="inline" style="margin-top:10px">
        @csrf
        <input type="text" name="amount" placeholder="Payment" size="9" required aria-label="Payment">
        <select name="method" aria-label="Paid by"><option value="cash">Cash</option><option value="card">Card</option><option value="bank">Bank transfer</option><option value="cheque">Cheque</option></select>
        <input type="text" name="reference" placeholder="Reference" maxlength="120" aria-label="Reference">
        <button class="btn btn-primary" type="submit">Take the payment</button>
    </form>
    @endif
    <div style="margin-top:12px">
        @if ($st === 'tentative' && ($can['edit'] ?? false))<form method="POST" action="{{ route('banquets.confirm', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Confirm the event</button></form>@endif
        @if ($st === 'confirmed' && ($can['approve'] ?? false))<form method="POST" action="{{ route('banquets.complete', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Mark completed</button></form>@endif
        @if ($live && ($can['edit'] ?? false))<form method="POST" action="{{ route('banquets.cancel', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel this event? Payments already taken are kept.">Cancel the event</button></form>@endif
    </div>
    @if (count($pays))
    <h3 style="margin-top:14px">Payments</h3>
    <div class="table-wrap"><table class="list"><tbody>
        @foreach ($pays as $p)<tr><td>{{ $p->data['date'] ?? '' }}</td><td class="right">{{ $m($p->data['amount'] ?? 0) }}</td><td>{{ ucfirst($p->data['method'] ?? '') }}</td><td>{{ $p->data['reference'] ?? '' }}</td><td>{{ $p->data['by'] ?? '' }}</td></tr>@endforeach
    </tbody></table></div>
    @endif
    <p class="muted">Price = hall rent + package per guest x guests + the lines above. Completed needs the event day to have come and nothing owed. A cancelled event keeps its payments (no refund is made here).</p>
</div>
