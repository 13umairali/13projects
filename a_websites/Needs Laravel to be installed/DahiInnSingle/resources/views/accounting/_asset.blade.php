{{-- Dahiinn P4.S3 ID-0013 LOCKED R2 --}}
@php
    $cur = app(\App\Services\RecordService::class)->currency();
    $m = fn ($v) => \App\Support\Money::format((int) $v, $cur);
    $fa = app(\App\Services\FixedAssetService::class);
    $posted = !empty($rec->data['purchase_voucher']);
    $disposed = ($rec->data['status'] ?? '') === 'disposed';
    $cash = \App\Models\Record::query()->where('register', 'accounts')->get()->filter(fn ($a) => !empty($a->data['bank']) && ($a->data['active'] ?? true) !== false)->sortBy(fn ($a) => (string) ($a->data['code'] ?? ''));
    $today = app(\App\Services\FrontDeskService::class)->today(auth()->user());
@endphp
<div class="card" style="margin-top:14px">
    <h3>In the books</h3>
    <p>Cost {{ $m($rec->data['cost'] ?? 0) }}, depreciation so far {{ $m($rec->data['depreciated'] ?? 0) }}, net book value <strong>{{ $m($fa->netBook($rec)) }}</strong>.
        @if ($posted) Depreciated for {{ (int) ($rec->data['dep_months'] ?? 0) }} of {{ (int) ($rec->data['life_months'] ?? 0) }} months. @endif</p>
    @if ($disposed)
        <p>Disposed of on {{ $rec->data['disposed_on'] ?? '' }}.</p>
    @elseif (!$posted && ($can['add'] ?? false))
        <form method="POST" action="{{ route('accounting.assets.purchase', ['id' => $rec->id]) }}" class="inline">@csrf
            <select name="from" required><option value="">Paid from</option><option value="payable">Bought on credit (Accounts Payable)</option>@foreach ($cash as $a)<option value="{{ $a->id }}">{{ $a->data['code'] ?? '' }} - {{ $a->data['name'] ?? '' }}</option>@endforeach</select>
            <input type="date" name="date" value="{{ $rec->data['purchase_date'] ?? $today }}" max="{{ $today }}">
            <button class="btn btn-primary" type="submit">Post the purchase</button></form>
    @elseif ($posted)
        @if ($can['add'] ?? false)
        <form method="POST" action="{{ route('accounting.assets.depreciate', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn" type="submit">Post depreciation up to the last month-end</button></form>
        @endif
        @if ($can['approve'] ?? false)
        <form method="POST" action="{{ route('accounting.assets.dispose', ['id' => $rec->id]) }}" class="inline" style="margin-top:8px">@csrf
            <input type="date" name="date" value="{{ $today }}" max="{{ $today }}" required>
            <input type="text" name="proceeds" placeholder="Sale proceeds (blank = none)" size="18">
            <select name="method"><option value="bank">Proceeds in the bank</option><option value="cash">Proceeds in cash</option></select>
            <button class="btn btn-danger" type="submit" data-confirm="Dispose of this asset? The books are updated and the asset stops depreciating.">Dispose of this asset</button></form>
        @endif
    @endif
</div>
