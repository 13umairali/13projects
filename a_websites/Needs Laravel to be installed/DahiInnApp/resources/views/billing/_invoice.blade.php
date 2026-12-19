{{-- Dahiinn P2.S5 ID-0011 LOCKED R1 --}}
@php
    $cur = app(\App\Services\RecordService::class)->currency();
    $fmt = fn ($v) => \App\Support\Money::format((int) $v, $cur);
    $left = (int) ($rec->data['total'] ?? 0) - (int) ($rec->data['credited'] ?? 0);
    $notes = \App\Models\Record::query()->where('register', 'credit_notes')->where('data->invoice', (string) $rec->id)->orderBy('created_at')->get();
@endphp
<div class="card" style="margin-top:14px">
    <h3>Invoice lines (reservation {{ $rec->data['reservation_number'] ?? '' }})</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Description</th><th>Category</th><th class="right">Amount</th></tr></thead>
            <tbody>
            @foreach (($rec->data['lines'] ?? []) as $l)
                <tr><td>{{ $l['date'] ?? '' }}</td><td>{{ $l['description'] ?? '' }}</td><td>{{ ucfirst((string) ($l['category'] ?? '')) }}</td><td class="right">{{ $fmt($l['amount'] ?? 0) }}</td></tr>
            @endforeach
            <tr><td colspan="3"><strong>Total</strong></td><td class="right"><strong>{{ $fmt($rec->data['total'] ?? 0) }}</strong></td></tr>
            <tr><td colspan="3">Credited</td><td class="right">{{ $fmt($rec->data['credited'] ?? 0) }}</td></tr>
            <tr><td colspan="3"><strong>Net</strong></td><td class="right"><strong>{{ $fmt($left) }}</strong></td></tr>
            </tbody>
        </table>
    </div>
    @if ($notes->count())
        <h3>Credit notes</h3>
        <ul>@foreach ($notes as $n)<li>{{ $n->data['number'] ?? '' }} - {{ $n->data['date'] ?? '' }} - {{ $fmt($n->data['amount'] ?? 0) }} - {{ $n->data['reason'] ?? '' }}</li>@endforeach</ul>
    @endif
    @if (($can['approve'] ?? false) && $left > 0)
    <form method="POST" action="{{ route('billing.credit', ['id' => $rec->id]) }}" style="margin-top:10px">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="cn_amt">Credit note amount (at most {{ $fmt($left) }})</label><input type="text" id="cn_amt" name="amount" inputmode="decimal" required></div>
            <div class="field"><label for="cn_reason">Reason</label><input type="text" id="cn_reason" name="reason" maxlength="190" required></div>
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit" data-confirm="Write this credit note?">Write the credit note</button></div>
    </form>
    @endif
</div>
