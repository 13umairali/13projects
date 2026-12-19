{{-- Dahiinn P3.S3 ID-0015 LOCKED R1 --}}
@php
    $svc = app(\App\Services\PurchasingService::class);
    $cur = app(\App\Services\RecordService::class)->currency();
    $left = $svc->outstanding($rec);
    $pays = \App\Models\Record::query()->where('register', 'supplier_payments')->where('data->bill', (string) $rec->id)->orderBy('created_at')->get();
    $labels = ['unpaid' => 'Unpaid', 'partial' => 'Part paid', 'paid' => 'Paid'];
@endphp
<div class="card" style="margin-top:14px">
    <h3>{{ $labels[$rec->data['status'] ?? 'unpaid'] ?? '' }}: still owed {{ \App\Support\Money::format($left, $cur) }}</h3>
    <p class="muted">Amount {{ \App\Support\Money::format((int) ($rec->data['amount'] ?? 0), $cur) }}, paid {{ \App\Support\Money::format((int) ($rec->data['paid'] ?? 0), $cur) }}.</p>
    @if ($pays->count())
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Paid by</th><th>Reference</th><th class="right">Amount</th></tr></thead>
            <tbody>
            @foreach ($pays as $p)
                <tr><td>{{ $p->data['date'] ?? '' }}</td><td>{{ ['cash' => 'Cash', 'bank' => 'Bank transfer', 'card' => 'Card', 'cheque' => 'Cheque'][$p->data['method'] ?? ''] ?? '' }}</td><td>{{ $p->data['reference'] ?? '' }}</td><td class="right">{{ \App\Support\Money::format((int) ($p->data['amount'] ?? 0), $cur) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @if ($left > 0 && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('purchasing.bill.pay', ['id' => $rec->id]) }}" class="inline" style="margin-top:10px">
            @csrf
            <input type="text" name="amount" value="{{ number_format($left / (10 ** \App\Support\Money::exponent($cur)), \App\Support\Money::exponent($cur), '.', '') }}" required aria-label="Amount to pay">
            <select name="method" aria-label="Paid by"><option value="bank">Bank transfer</option><option value="cash">Cash</option><option value="card">Card</option><option value="cheque">Cheque</option></select>
            <input type="text" name="reference" placeholder="Reference" maxlength="120" aria-label="Reference">
            <button class="btn btn-primary" type="submit">Record the payment</button>
        </form>
    @elseif ($left > 0)
        <p class="muted">Paying a bill needs a purchasing manager (permission "approve").</p>
    @endif
</div>
