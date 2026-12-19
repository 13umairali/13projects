{{-- Dahiinn P3.S2 ID-0010 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Stock count')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'inventory']) }}">Inventory &amp; Stores</a></div>
        <h1>Stock count</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('stock_counts') }}">Past counts</a></div>
</div>
<form method="GET" action="{{ route('inventory.count') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid">
        <div class="field"><label for="store">Store to count</label>
            <select id="store" name="store" required><option value="">Choose</option>@foreach ($stores as $s)<option value="{{ $s->id }}" @if ($store && $store->id === $s->id) selected @endif>{{ $s->title }}</option>@endforeach</select></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Show the count sheet</button></div>
</form>
@if ($store)
<form method="POST" action="{{ route('inventory.count.post') }}" class="card">
    @csrf
    <input type="hidden" name="store" value="{{ $store->id }}">
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Item</th><th>Unit</th><th class="right">In the books</th><th>Counted</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['item']->title }}</td><td>{{ $row['item']->data['unit'] ?? '' }}</td><td class="right">{{ $row['book'] }}</td>
                    <td><input type="number" min="0" name="counted[{{ $row['item']->id }}]" value="{{ old('counted.' . $row['item']->id) }}" aria-label="Counted {{ $row['item']->title }}"></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No items. Add Items first.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($canPost)
        <div class="field"><label for="note">Note (optional)</label><input type="text" id="note" name="note" maxlength="190" value="{{ old('note') }}"></div>
        <div class="savebar"><button class="btn btn-primary" type="submit" data-confirm="Post the differences to the stock?">Post the count</button></div>
        <p class="muted">Leave an item empty if it was not counted. Only the items you fill in are compared; every difference becomes a stock movement.</p>
    @else
        <p class="muted">Posting a count needs a supervisor (permission "approve"). You can see the sheet and print it.</p>
    @endif
</form>
@endif
@endsection
