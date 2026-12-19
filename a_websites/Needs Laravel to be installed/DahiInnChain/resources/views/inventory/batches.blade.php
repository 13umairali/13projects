{{-- Dahiinn P3.S2 ID-0011 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Batches and expiry')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'inventory']) }}">Inventory &amp; Stores</a></div>
        <h1>Batches and expiry</h1>
    </div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Item</th><th>Store</th><th>Batch</th><th>Expiry</th><th class="right">Quantity</th><th>State</th></tr></thead>
        <tbody>
        @forelse ($rows as $b)
            <tr>
                <td>{{ $names['items'][$b['item']] ?? '-' }}</td><td>{{ $names['stores'][$b['store']] ?? '-' }}</td><td>{{ $b['batch'] }}</td>
                <td>{{ $b['expiry'] ?: 'no expiry' }}</td><td class="right">{{ $b['qty'] }}</td>
                <td>@if ($b['expiry'] && $b['expiry'] < $today)<strong>Expired</strong>@elseif ($b['expiry'] && $b['expiry'] <= $soon)Expires soon @else OK @endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No batches. Mark an item "Track batches and expiry", then receive it with a batch number and an expiry date.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">Sorted by expiry date. "Expires soon" means within 30 days. Expired stock cannot be issued or transferred: write it off with an adjustment (minus change).</p>
@endsection
