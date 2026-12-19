{{-- Dahiinn P3.S4 ID-0016 LOCKED R3 --}}
@php
    $svc = app(\App\Services\KitchenService::class);
    $cur = app(\App\Services\RecordService::class)->currency();
    $lines = $svc->recipeLines($rec);
    $itemsAll = \App\Models\Record::query()->where('register', 'inv_items')->where('property_id', $rec->property_id)->orderBy('title')->get();
    $menu = \App\Models\Record::query()->where('register', 'menu_items')->find($rec->data['menu_item'] ?? '');
    $cost = $menu ? $svc->portionCost($menu) : 0;
    $price = (int) ($menu->data['price'] ?? 0);
@endphp
<div class="card" style="margin-top:14px">
    <h3>Ingredients for one portion</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Ingredient</th><th class="right">Quantity</th><th class="right">Last cost</th><th class="right">Cost</th><th></th></tr></thead>
            <tbody>
            @forelse ($lines as $l)
                @php $it = $itemsAll->firstWhere('id', $l->data['item']); $c = (int) ($it->data['cost'] ?? 0); @endphp
                <tr>
                    <td>{{ $it->title ?? '-' }} <span class="muted">({{ $it->data['unit'] ?? '' }})</span></td><td class="right">{{ $l->data['quantity'] }}</td>
                    <td class="right">{{ \App\Support\Money::format($c, $cur) }}</td><td class="right">{{ \App\Support\Money::format($c * (int) $l->data['quantity'], $cur) }}</td>
                    <td class="right">@if ($can['edit'] ?? false)<form method="POST" action="{{ route('kitchen.recipe.line.remove', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Remove</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No ingredients yet.</td></tr>
            @endforelse
            <tr><td colspan="3" class="right"><strong>Cost of one portion</strong></td><td class="right"><strong>{{ \App\Support\Money::format($cost, $cur) }}</strong></td><td></td></tr>
            <tr><td colspan="3" class="right">Menu price</td><td class="right">{{ \App\Support\Money::format($price, $cur) }}</td><td></td></tr>
            <tr><td colspan="3" class="right">Food cost</td><td class="right">{{ $price > 0 ? round($cost * 100 / $price, 1) . ' %' : '-' }}</td><td></td></tr>
            </tbody>
        </table>
    </div>
    @if ($can['edit'] ?? false)
    <form method="POST" action="{{ route('kitchen.recipe.line', ['id' => $rec->id]) }}" class="inline" style="margin-top:10px">
        @csrf
        <select name="item" required aria-label="Ingredient"><option value="">Ingredient</option>@foreach ($itemsAll as $i)<option value="{{ $i->id }}">{{ $i->title }} ({{ $i->data['unit'] ?? '' }})</option>@endforeach</select>
        <input type="number" name="quantity" min="1" value="1" required aria-label="Quantity per portion">
        <button class="btn" type="submit">Add ingredient</button>
    </form>
    @endif
    <p class="muted">Quantities are whole numbers in the stock unit of the ingredient (grams, pieces...). When the kitchen marks a dish ready, these ingredients leave the store chosen above.</p>
</div>
