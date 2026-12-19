{{-- Dahiinn P3.S4 ID-0011 LOCKED R3 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'kitchen']) }}">Kitchen &amp; Restaurant</a></div>
        <h1>{{ $title }}</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('kitchen.pos') }}">POS</a></div>
</div>
@if ($canAdd)
    @if ($mode === 'room_service')
    <form method="POST" action="{{ route('kitchen.order.open') }}" class="card" style="margin-bottom:14px">
        @csrf
        <input type="hidden" name="type" value="room_service">
        <div class="form-grid">
            <div class="field"><label for="room">Room (with a guest)</label>
                <select id="room" name="room" required><option value="">Choose</option>@foreach ($rooms as $id => $t)<option value="{{ $id }}">{{ $t }}</option>@endforeach</select></div>
            <div class="field"><label for="note">Note (optional)</label><input type="text" id="note" name="note" maxlength="190"></div>
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit">Open the order</button></div>
        <p class="muted">The order can be charged to the room folio (window A) when it is settled.</p>
    </form>
    @else
    <form method="POST" action="{{ route('kitchen.order.open') }}" class="card" style="margin-bottom:14px">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="type">Kind</label><select id="type" name="type" required><option value="take_away">Take-away</option><option value="delivery">Delivery</option></select></div>
            <div class="field"><label for="customer">Customer name</label><input type="text" id="customer" name="customer" maxlength="120" required></div>
            <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" maxlength="40"></div>
            <div class="field"><label for="address">Address (delivery)</label><input type="text" id="address" name="address" maxlength="190"></div>
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit">Open the order</button></div>
        <p class="muted">A delivery needs the phone number and the address. Take-away and delivery are paid in cash or by card.</p>
    </form>
    @endif
@endif
@include('kitchen._orders', ['orders' => $orders, 'currency' => $currency])
@endsection
