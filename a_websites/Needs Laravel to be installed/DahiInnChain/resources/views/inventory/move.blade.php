{{-- Dahiinn P3.S2 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'inventory']) }}">Inventory &amp; Stores</a></div>
        <h1>{{ $title }}</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('inventory.balance') }}">Stock balance</a></div>
</div>
<form method="POST" action="{{ route('inventory.' . $mode . '.post') }}" class="card">
    @csrf
    <div class="form-grid">
        <div class="field"><label for="item">Item</label>
            <select id="item" name="item" required><option value="">Choose</option>@foreach ($items as $i)<option value="{{ $i->id }}" @if (old('item') === (string) $i->id) selected @endif>{{ $i->title }} ({{ $i->data['unit'] ?? '' }}){{ !empty($i->data['track_batches']) ? ' - batches' : '' }}</option>@endforeach</select></div>
        <div class="field"><label for="store">{{ $mode === 'transfer' ? 'From store' : 'Store' }}</label>
            <select id="store" name="store" required><option value="">Choose</option>@foreach ($stores as $s)<option value="{{ $s->id }}" @if (old('store') === (string) $s->id) selected @endif>{{ $s->title }}</option>@endforeach</select></div>
        @if ($mode === 'transfer')
        <div class="field"><label for="to_store">To store</label>
            <select id="to_store" name="to_store" required><option value="">Choose</option>@foreach ($stores as $s)<option value="{{ $s->id }}" @if (old('to_store') === (string) $s->id) selected @endif>{{ $s->title }}</option>@endforeach</select></div>
        @endif
        <div class="field"><label for="quantity">{{ $mode === 'adjust' ? 'Change (+ adds, - removes)' : 'Quantity' }}</label><input type="number" id="quantity" name="quantity" value="{{ old('quantity', $mode === 'adjust' ? '' : 1) }}" required></div>
        @if ($mode === 'receive')
        <div class="field"><label for="cost">Cost per unit ({{ $currency }}, optional)</label><input type="text" id="cost" name="cost" value="{{ old('cost') }}" placeholder="12.50"></div>
        @endif
        @if ($mode === 'receive' || $mode === 'adjust')
        <div class="field"><label for="batch">Batch number (items with batches)</label><input type="text" id="batch" name="batch" maxlength="60" value="{{ old('batch') }}"></div>
        <div class="field"><label for="expiry">Expiry date (items with batches)</label><input type="date" id="expiry" name="expiry" value="{{ old('expiry') }}"></div>
        @endif
        <div class="field"><label for="text">{{ ['receive' => 'Supplier or delivery note (optional)', 'issue' => 'Who or what it is for (needed)', 'transfer' => 'Note (optional)', 'adjust' => 'Reason (needed)'][$mode] }}</label>
            <input type="text" id="text" name="text" maxlength="120" value="{{ old('text') }}" @if ($mode === 'issue' || $mode === 'adjust') required @endif></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">{{ ['receive' => 'Receive', 'issue' => 'Issue', 'transfer' => 'Transfer', 'adjust' => 'Post the adjustment'][$mode] }}</button></div>
    @if ($mode === 'issue' || $mode === 'transfer')<p class="muted">Items with batches leave in the order of the expiry date (first to expire first). Expired stock is never issued: write it off with an adjustment.</p>@endif
    @if ($mode === 'adjust')<p class="muted">An adjustment needs a supervisor. A minus change can write off expired stock. Stock cannot go below zero.</p>@endif
</form>
@endsection
