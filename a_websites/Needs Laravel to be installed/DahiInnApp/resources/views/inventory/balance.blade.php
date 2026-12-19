{{-- Dahiinn P3.S2 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Stock balance')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'inventory']) }}">Inventory &amp; Stores</a></div>
        <h1>Stock balance</h1>
    </div>
    <div class="inline">
        <a class="btn" href="{{ route('inventory.receive') }}">Receive</a>
        <a class="btn" href="{{ route('inventory.issue') }}">Issue</a>
        <a class="btn" href="{{ route('inventory.transfer') }}">Transfer</a>
    </div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Item</th><th>Unit</th>@foreach ($stores as $s)<th class="right">{{ $s->title }}</th>@endforeach <th class="right">Total</th><th class="right">Value</th></tr></thead>
        <tbody>
        @forelse ($items as $i)
            @php
                $row = $bal[(string) $i->id] ?? [];
                $total = array_sum($row);
                $level = (int) ($i->data['reorder_level'] ?? 0);
            @endphp
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'inv_items', 'id' => $i->id]) }}">{{ $i->title }}</a>@if ($level > 0 && $total <= $level) <span class="muted">(reorder)</span>@endif</td>
                <td>{{ $i->data['unit'] ?? '' }}</td>
                @foreach ($stores as $s)<td class="right">{{ $row[(string) $s->id] ?? 0 }}</td>@endforeach
                <td class="right"><strong>{{ $total }}</strong></td>
                <td class="right">{{ \App\Support\Money::format($total * (int) ($i->data['cost'] ?? 0), $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="{{ 4 + count($stores) }}" class="muted">No items yet. Add Items and Stores first, then Receive goods.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<h2 style="margin-top:24px">Latest movements</h2>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Date</th><th>Item</th><th>Store</th><th>Kind</th><th class="right">Quantity</th><th>Batch</th><th>Reference</th></tr></thead>
        <tbody>
        @forelse ($recent as $m)
            <tr>
                <td>{{ $m->data['date'] ?? '' }}</td>
                <td>{{ $names['items'][$m->data['item'] ?? ''] ?? '-' }}</td>
                <td>{{ $names['stores'][$m->data['store'] ?? ''] ?? '-' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $m->data['kind'] ?? '')) }}</td>
                <td class="right">{{ ($m->data['qty'] ?? 0) > 0 ? '+' : '' }}{{ $m->data['qty'] ?? 0 }}</td>
                <td>{{ $m->data['batch'] ?? '' }}</td>
                <td>{{ $m->data['reference'] ?? '' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No movements yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">The stock is the total of all movements. Nothing is typed as a total: use Receive, Issue, Transfer, Adjustments or Stock Count. The value is the stock times the last cost of the item.</p>
@endsection
