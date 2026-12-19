{{-- Dahiinn P4.S1 ID-0016 LOCKED R1 --}}
@php
    $svc = app(\App\Services\AccountingService::class);
    $cur = app(\App\Services\RecordService::class)->currency();
    $m = fn ($v) => $v ? \App\Support\Money::format((int) $v, $cur) : '';
    $lines = $svc->lines($rec);
    $accs = \App\Models\Record::query()->where('register', 'accounts')->get()->keyBy('id');
    $st = $rec->data['status'] ?? 'posted';
    $other = !empty($rec->data['reversed_by']) ? $rec->data['reversed_by'] : ($rec->data['reversal_of'] ?? null);
@endphp
<div class="card" style="margin-top:14px">
    <h3>{{ $rec->data['number'] ?? '' }} - {{ ucfirst($st) }}</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Account</th><th>Memo</th><th class="right">Debit</th><th class="right">Credit</th></tr></thead>
            <tbody>
            @foreach ($lines as $l)
                @php $a = $accs[$l->data['account']] ?? null; @endphp
                <tr><td>{{ $a ? ($a->data['code'] ?? '') . ' - ' . ($a->data['name'] ?? '') : '-' }}</td><td>{{ $l->data['memo'] ?? '' }}</td><td class="right">{{ $m($l->data['debit']) }}</td><td class="right">{{ $m($l->data['credit']) }}</td></tr>
            @endforeach
            <tr><td colspan="2"><strong>Total</strong></td><td class="right"><strong>{{ \App\Support\Money::format((int) ($rec->data['total'] ?? 0), $cur) }}</strong></td><td class="right"><strong>{{ \App\Support\Money::format((int) ($rec->data['total'] ?? 0), $cur) }}</strong></td></tr>
            </tbody>
        </table>
    </div>
    @if ($other)<p>{{ $st === 'reversed' ? 'Reversed by' : 'Reversal of' }} <a href="{{ route('records.show', ['register' => 'vouchers', 'id' => $other]) }}">this voucher</a>.</p>@endif
    @if ($st === 'posted' && ($can['approve'] ?? false))
    <form method="POST" action="{{ route('accounting.reverse', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Reverse this voucher? A new voucher with debit and credit swapped is posted today.">Reverse this voucher</button></form>
    @endif
    <p class="muted">A posted voucher is never edited or deleted. To correct it, reverse it and post the right one.</p>
</div>
