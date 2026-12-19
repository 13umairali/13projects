{{-- Dahiinn P3.S2 ID-0012 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Reorder alerts')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'inventory']) }}">Inventory &amp; Stores</a></div>
        <h1>Reorder alerts</h1>
    </div>
    <div class="inline">@if ($canAdd)<a class="btn" href="{{ route('inventory.receive') }}">Receive goods</a>@endif</div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Item</th><th class="right">In stock</th><th class="right">Reorder level</th><th class="right">Suggested order</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'inv_items', 'id' => $r['item']->id]) }}">{{ $r['item']->title }}</a></td>
                <td class="right">{{ $r['on_hand'] }}</td><td class="right">{{ $r['level'] }}</td><td class="right">{{ $r['suggest'] }} {{ $r['item']->data['unit'] ?? '' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">Nothing to reorder. Items without a reorder level are not watched.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">An item is listed when its stock in all stores is at or below its reorder level. The suggested order is the item's reorder quantity, or twice the level minus the stock when no quantity is set.</p>
@endsection
