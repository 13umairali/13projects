{{-- Dahiinn P3.S4 ID-0014 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Waste')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'kitchen']) }}">Kitchen &amp; Restaurant</a></div>
        <h1>Waste</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('kitchen.food_cost') }}">Food cost report</a></div>
</div>
@if ($canAdd)
<form method="POST" action="{{ route('kitchen.waste.post') }}" class="card" style="margin-bottom:14px">
    @csrf
    <div class="form-grid">
        <div class="field"><label for="kind">What was wasted</label><select id="kind" name="kind"><option value="ingredient">An ingredient (leaves the stock)</option><option value="dish">A made dish (cost only)</option></select></div>
        <div class="field"><label for="item">Ingredient</label><select id="item" name="item"><option value="">-</option>@foreach ($items as $i)<option value="{{ $i->id }}">{{ $i->title }}</option>@endforeach</select></div>
        <div class="field"><label for="store">Store it was in</label><select id="store" name="store"><option value="">-</option>@foreach ($stores as $s)<option value="{{ $s->id }}">{{ $s->title }}</option>@endforeach</select></div>
        <div class="field"><label for="menu_item">Dish</label><select id="menu_item" name="menu_item"><option value="">-</option>@foreach ($menu as $m)<option value="{{ $m->id }}">{{ $m->title }}</option>@endforeach</select></div>
        <div class="field"><label for="quantity">Quantity</label><input type="number" id="quantity" name="quantity" min="1" value="1" required></div>
        <div class="field"><label for="reason">Reason</label><select id="reason" name="reason">@foreach (['spoiled' => 'Spoiled', 'expired' => 'Expired', 'burnt' => 'Burnt', 'dropped' => 'Dropped', 'returned' => 'Returned by a guest', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
        <div class="field"><label for="notes">Notes</label><input type="text" id="notes" name="notes" maxlength="190"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Record the waste</button></div>
    <p class="muted">An ingredient is taken out of the stock (an adjustment, expired stock first). A dish was already made, so its ingredients are already out: only its cost is recorded.</p>
</form>
@endif
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Date</th><th>What</th><th class="right">Qty</th><th>Reason</th><th class="right">Cost</th><th>By</th></tr></thead>
        <tbody>
        @forelse ($log as $w)
            <tr>
                <td>{{ $w->data['date'] ?? '' }}</td>
                <td>{{ ($w->data['kind'] ?? '') === 'dish' ? ($names['menu'][$w->data['menu_item'] ?? ''] ?? '-') : ($names['items'][$w->data['item'] ?? ''] ?? '-') }}</td>
                <td class="right">{{ $w->data['quantity'] ?? '' }}</td><td>{{ ucfirst($w->data['reason'] ?? '') }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($w->data['cost'] ?? 0), $currency) }}</td><td>{{ $w->data['by'] ?? '' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No waste recorded.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
