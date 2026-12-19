{{-- Dahiinn P3.S5 ID-0013 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Order ' . ($o->data['number'] ?? ''))

@section('content')
@php
    $st = $o->data['status'] ?? 'open';
    $type = $o->data['type'] ?? '';
    $ls = ['draft' => 'Not sent', 'new' => 'Sent', 'preparing' => 'Preparing', 'ready' => 'Ready', 'served' => 'Served', 'cancelled' => 'Cancelled'];
@endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('kitchen.pos') }}">POS</a></div>
        <h1>{{ $o->title }}</h1>
        @php $tipShown = (int) ($o->data['tip'] ?? 0); @endphp
        <div class="muted">{{ ['open' => 'Open', 'paid' => 'Paid', 'cancelled' => 'Cancelled'][$st] ?? $st }}@if ($type === 'delivery') - {{ $o->data['phone'] ?? '' }}, {{ $o->data['address'] ?? '' }}@endif @if (!empty($o->data['method'])) - paid by {{ ['cash' => 'cash', 'card' => 'card', 'room' => 'room folio'][$o->data['method']] ?? '' }}@endif</div>
    </div>
    <div class="inline"><a class="btn" href="{{ route('kitchen.display') }}">Kitchen display</a></div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Dish</th><th class="right">Qty</th><th class="right">Price</th><th class="right">Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($lines as $l)
            @php $s = $l->data['status'] ?? ''; @endphp
            <tr>
                <td>{{ $l->data['name'] ?? '' }}@if (!empty($l->data['note']))<div class="muted">{{ $l->data['note'] }}</div>@endif @if (!empty($l->data['short']))<div class="muted">Not in stock: {{ implode(', ', (array) $l->data['short']) }}</div>@endif</td>
                <td class="right">{{ $l->data['quantity'] ?? '' }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($l->data['unit_price'] ?? 0), $currency) }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($l->data['quantity'] ?? 0) * (int) ($l->data['unit_price'] ?? 0), $currency) }}</td>
                <td>{{ $ls[$s] ?? $s }}</td>
                <td class="right">
                    @if ($st === 'open' && $canEdit)
                        @if ($s === 'draft')<form method="POST" action="{{ route('kitchen.line.remove', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Remove</button></form>@endif
                        @if (in_array($s, ['new', 'preparing'], true))<form method="POST" action="{{ route('kitchen.line.cancel', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel this dish?">Cancel</button></form>@endif
                        @if ($s === 'ready')<form method="POST" action="{{ route('kitchen.line.serve', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Served</button></form>@endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No dishes yet.</td></tr>
        @endforelse
        <tr><td colspan="3" class="right"><strong>Total</strong></td><td class="right"><strong>{{ \App\Support\Money::format($total, $currency) }}</strong></td><td colspan="2"></td></tr>
        @if ((int) ($o->data['tip'] ?? 0) > 0)<tr><td colspan="3" class="right">Tip</td><td class="right">{{ \App\Support\Money::format((int) $o->data['tip'], $currency) }}</td><td colspan="2"></td></tr>@endif
        </tbody>
    </table>
</div>
@if ($st === 'open')
    @if ($canAdd)
    <form method="POST" action="{{ route('kitchen.order.line', ['id' => $o->id]) }}" class="card" style="margin-top:14px">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="menu_item">Dish</label>
                <select id="menu_item" name="menu_item" required><option value="">Choose</option>@foreach ($menu as $m)<option value="{{ $m->id }}">{{ $m->title }} - {{ \App\Support\Money::format((int) ($m->data['price'] ?? 0), $currency) }}</option>@endforeach</select></div>
            <div class="field"><label for="quantity">Quantity</label><input type="number" id="quantity" name="quantity" min="1" max="99" value="1" required></div>
            <div class="field"><label for="note">Note (no onion, well done...)</label><input type="text" id="note" name="note" maxlength="120"></div>
        </div>
        <div class="savebar"><button class="btn" type="submit">Add the dish</button></div>
    </form>
    @endif
    @if ($canEdit)
    <div class="card" style="margin-top:14px">
        <form method="POST" action="{{ route('kitchen.order.send', ['id' => $o->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Send to the kitchen</button></form>
        <form method="POST" action="{{ route('kitchen.order.settle', ['id' => $o->id]) }}" class="inline">
            @csrf
            <input type="text" name="tip" placeholder="Tip (optional)" size="10" aria-label="Tip">
            <select name="method" aria-label="Paid by"><option value="cash">Cash</option><option value="card">Card</option>@if ($type === 'room_service')<option value="room">Charge to the room</option>@endif</select>
            <button class="btn btn-primary" type="submit">Settle the order</button>
        </form>
        <form method="POST" action="{{ route('kitchen.order.cancel', ['id' => $o->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel the whole order?">Cancel the order</button></form>
        <p class="muted">Settle is possible when every dish is served. The kitchen marks a dish ready on the Kitchen display; the ingredients leave the stock then.</p>
    </div>
    @endif
@endif
@endsection
