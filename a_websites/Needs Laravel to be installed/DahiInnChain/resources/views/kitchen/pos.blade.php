{{-- Dahiinn P3.S4 ID-0008 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'POS')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'kitchen']) }}">Kitchen &amp; Restaurant</a></div>
        <h1>POS</h1>
    </div>
    <div class="inline">
        <a class="btn" href="{{ route('kitchen.tables') }}">Table board</a>
        <a class="btn" href="{{ route('kitchen.display') }}">Kitchen display</a>
        <a class="btn" href="{{ \App\Support\Registers::url('rest_orders') }}">All orders</a>
    </div>
</div>
@if ($canAdd)
<form method="POST" action="{{ route('kitchen.order.open') }}" class="card" style="margin-bottom:14px">
    @csrf
    <input type="hidden" name="type" value="dine_in">
    <div class="form-grid">
        <div class="field"><label for="table">New dine-in order: table</label>
            <select id="table" name="table" required><option value="">Choose a free table</option>@foreach ($free as $f)<option value="{{ $f['table']->id }}">{{ $f['table']->title }}</option>@endforeach</select></div>
        <div class="field"><label for="covers">Guests</label><input type="number" id="covers" name="covers" min="0" max="99" value="2"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Open the order</button></div>
    <p class="muted">Room service and take-away orders start from their own tiles.</p>
</form>
@endif
@include('kitchen._orders', ['orders' => $orders, 'currency' => $currency])
@endsection
