{{-- Dahiinn P2.S5 ID-0010 LOCKED R1 --}}
@php
    $bill = app(\App\Services\BillingService::class);
    $t = $bill->totals($rec);
    $open = ($rec->data['status'] ?? 'open') === 'open';
    $cur = app(\App\Services\RecordService::class)->currency();
    $fmt = fn ($v) => \App\Support\Money::format((int) $v, $cur);
    $charges = $bill->allCharges($rec);
    $pays = $bill->payments($rec);
    $res = \App\Models\Record::query()->where('register', 'reservations')->find($rec->data['reservation'] ?? '');
    $canAdd = $can['add'] ?? false;
    $canEdit = $can['edit'] ?? false;
    $canApprove = $can['approve'] ?? false;
@endphp
<div class="card" style="margin-top:14px">
    <h3>Folio: {{ $open ? 'open' : 'closed' }}@if ($res) <span class="muted"><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $res->id]) }}">{{ $res->data['number'] ?? '' }}</a></span>@endif</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Window</th><th class="right">Charges</th><th class="right">Paid</th><th class="right">Balance</th></tr></thead>
            <tbody>
            @foreach (\App\Services\BillingService::WINDOWS as $w)
                @if ($t['charges'][$w] !== 0 || $t['paid'][$w] !== 0 || $w === 'A')
                <tr><td>{{ $w }}</td><td class="right">{{ $fmt($t['charges'][$w]) }}</td><td class="right">{{ $fmt($t['paid'][$w]) }}</td><td class="right">{{ $fmt($t['balance'][$w]) }}</td></tr>
                @endif
            @endforeach
            <tr><td><strong>All</strong></td><td class="right"><strong>{{ $fmt($t['total']) }}</strong></td><td class="right"><strong>{{ $fmt($t['paid_total']) }}</strong></td><td class="right"><strong>{{ $fmt($t['due']) }}</strong></td></tr>
            </tbody>
        </table>
    </div>
</div>
<div class="card" style="margin-top:14px">
    <h3>Charges</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Description</th><th>Category</th><th>Window</th><th class="right">Amount</th><th></th></tr></thead>
            <tbody>
            @forelse ($charges as $c)
                @php $void = !empty($c->data['voided']); @endphp
                <tr>
                    <td>{{ $c->data['date'] ?? '' }}</td>
                    <td>@if ($void)<s>{{ $c->data['description'] ?? '' }}</s> <span class="muted">voided: {{ $c->data['void_reason'] ?? '' }}</span>@else {{ $c->data["description"] ?? "" }} @endif</td>
                    <td>{{ ucfirst((string) ($c->data['category'] ?? '')) }}</td><td>{{ $c->data['window'] ?? 'A' }}</td><td class="right">{{ $fmt($c->data['amount'] ?? 0) }}</td>
                    <td class="right">
                        @if ($open && $canEdit && !$void)
                            <form method="POST" action="{{ route('billing.move', ['id' => $rec->id, 'cid' => $c->id]) }}" class="inline">@csrf
                                <select name="window" aria-label="Move to window">@foreach (\App\Services\BillingService::WINDOWS as $w)<option value="{{ $w }}" @selected(($c->data['window'] ?? 'A') === $w)>{{ $w }}</option>@endforeach</select>
                                <button class="btn" type="submit">Move</button></form>
                            <form method="POST" action="{{ route('billing.void', ['id' => $rec->id, 'cid' => $c->id]) }}" class="inline">@csrf
                                <input type="text" name="reason" placeholder="Reason to void" maxlength="190" required aria-label="Reason to void">
                                <button class="btn btn-danger" type="submit" data-confirm="Void this charge?">Void</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No charges yet. The night audit posts the room charge of every night.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($open && $canAdd)
    <form method="POST" action="{{ route('billing.charge', ['id' => $rec->id]) }}" style="margin-top:10px">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="c_desc">Description</label><input type="text" id="c_desc" name="description" maxlength="190" required></div>
            <div class="field"><label for="c_cat">Category</label><select id="c_cat" name="category">@foreach (\App\Services\BillingService::CATEGORIES as $k)<option value="{{ $k }}">{{ ucfirst($k) }}</option>@endforeach</select></div>
            <div class="field"><label for="c_amt">Amount (minus only for an adjustment)</label><input type="text" id="c_amt" name="amount" inputmode="decimal" required></div>
            <div class="field"><label for="c_win">Window</label><select id="c_win" name="window">@foreach (\App\Services\BillingService::WINDOWS as $w)<option value="{{ $w }}">{{ $w }}</option>@endforeach</select></div>
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit">Post the charge</button></div>
    </form>
    @endif
</div>
<div class="card" style="margin-top:14px">
    <h3>Payments</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Reference</th><th>Window</th><th class="right">Amount</th></tr></thead>
            <tbody>
            @forelse ($pays as $p)
                <tr><td>{{ $p->data['date'] ?? '' }}</td><td>{{ ucfirst((string) ($p->data['kind'] ?? '')) }}</td><td>{{ ucfirst((string) ($p->data['method'] ?? '')) }}</td><td>{{ $p->data['reference'] ?? '' }}</td><td>{{ $p->data['window'] ?? 'A' }}</td>
                    <td class="right">{{ ($p->data['kind'] ?? '') === 'refund' ? '-' : '' }}{{ $fmt($p->data['amount'] ?? 0) }}</td></tr>
            @empty
                <tr><td colspan="6" class="muted">No payments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($open && $canAdd)
    <form method="POST" action="{{ route('billing.payment', ['id' => $rec->id]) }}" style="margin-top:10px">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="p_amt">Amount</label><input type="text" id="p_amt" name="amount" inputmode="decimal" required></div>
            <div class="field"><label for="p_method">Method</label><select id="p_method" name="method">@foreach (['cash' => 'Cash', 'card' => 'Card', 'bank' => 'Bank transfer', 'cheque' => 'Cheque', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="field"><label for="p_win">Window</label><select id="p_win" name="window">@foreach (\App\Services\BillingService::WINDOWS as $w)<option value="{{ $w }}">{{ $w }}</option>@endforeach</select></div>
            <div class="field"><label for="p_ref">Reference (card slip, cheque number)</label><input type="text" id="p_ref" name="reference" maxlength="190"></div>
            @if ($canApprove)<div class="field"><label for="p_kind">Type</label><select id="p_kind" name="kind"><option value="payment">Payment</option><option value="refund">Refund (manager)</option></select></div>@else<input type="hidden" name="kind" value="payment">@endif
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit">Record</button></div>
    </form>
    @endif
</div>
@if ($open && $canEdit)
<div class="card" style="margin-top:14px">
    <h3>Close the folio</h3>
    <p class="muted">Only after the guest has checked out and every window has a balance of zero. Closing writes one invoice per window that has charges. After that nothing on the folio can be changed: use a credit note.</p>
    <form method="POST" action="{{ route('billing.close', ['id' => $rec->id]) }}">@csrf<button class="btn btn-primary" type="submit" data-confirm="Close this folio and write the invoices?">Close the folio and write the invoices</button></form>
</div>
@endif
