{{-- Dahiinn P3.S1 ID-0010 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Minibar')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'housekeeping']) }}">Housekeeping &amp; Laundry</a></div>
        <h1>Minibar</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('minibar_items') }}">Minibar items and prices</a></div>
</div>
@if ($canAdd)
<form method="POST" action="{{ route('housekeeping.minibar.post') }}" class="card" style="margin-bottom:14px">
    @csrf
    <p class="muted">The consumption is charged to the folio of the guest who is in the room (window A).</p>
    <div class="form-grid">
        <div class="field"><label for="room">Room (with a guest)</label><select id="room" name="room" required><option value="">Choose</option>@foreach ($rooms as $id => $t)<option value="{{ $id }}">{{ $t }}</option>@endforeach</select></div>
        <div class="field"><label for="item">Item</label><select id="item" name="item" required><option value="">Choose</option>@foreach ($items as $i)<option value="{{ $i->id }}">{{ $i->title }} - {{ \App\Support\Money::format((int) ($i->data['price'] ?? 0), $currency) }}</option>@endforeach</select></div>
        <div class="field"><label for="quantity">Quantity</label><input type="number" id="quantity" name="quantity" min="1" max="50" value="1" required></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Charge the guest</button></div>
</form>
@endif
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Date</th><th>Room</th><th>Guest</th><th>Item</th><th class="right">Qty</th><th class="right">Amount</th></tr></thead>
        <tbody>
        @forelse ($log as $l)
            <tr><td>{{ $l->data['date'] ?? '' }}</td><td>{{ app(\App\Services\RecordService::class)->titleOf('rooms', $l->data['room'] ?? null) }}</td><td>{{ $l->data['guest'] ?? '' }}</td>
                <td>{{ app(\App\Services\RecordService::class)->titleOf('minibar_items', $l->data['item'] ?? null) }}</td><td class="right">{{ $l->data['quantity'] ?? '' }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($l->data['amount'] ?? 0), $currency) }}</td></tr>
        @empty
            <tr><td colspan="6" class="muted">Nothing charged yet. Add the items and prices first.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
