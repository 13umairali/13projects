{{-- Dahiinn P3.S4 ID-0013 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Kitchen display')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'kitchen']) }}">Kitchen &amp; Restaurant</a></div>
        <h1>Kitchen display</h1>
    </div>
    <div class="inline">
        <a class="btn" href="{{ route('kitchen.display') }}">All</a>
        <a class="btn" href="{{ route('kitchen.display', ['station' => 'kitchen']) }}">Kitchen</a>
        <a class="btn" href="{{ route('kitchen.display', ['station' => 'bar']) }}">Bar</a>
        <a class="btn" href="{{ route('kitchen.display', ['station' => 'pastry']) }}">Pastry</a>
    </div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Order</th><th>Dish</th><th class="right">Qty</th><th>Note</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($lines as $l)
            @php $s = $l->data['status'] ?? ''; $o = $orders[$l->data['order'] ?? ''] ?? null; @endphp
            <tr>
                <td>{{ $o ? $o->title : '-' }}</td><td><strong>{{ $l->data['name'] ?? '' }}</strong></td><td class="right">{{ $l->data['quantity'] ?? '' }}</td>
                <td>{{ $l->data['note'] ?? '' }}</td><td>{{ ['new' => 'New', 'preparing' => 'Preparing', 'ready' => 'Ready, waiting for the waiter'][$s] ?? $s }}</td>
                <td class="right">@if ($canEdit)
                    @if ($s === 'new')<form method="POST" action="{{ route('kitchen.line.start', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn" type="submit">Start</button></form>@endif
                    @if (in_array($s, ['new', 'preparing'], true))<form method="POST" action="{{ route('kitchen.line.ready', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Ready</button></form>@endif
                @endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Nothing is waiting in the kitchen.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">The page reloads by itself every 30 seconds. "Ready" takes the recipe ingredients out of the stock.</p>
<script>setTimeout(function () { window.location.reload(); }, 30000);</script>
@endsection
