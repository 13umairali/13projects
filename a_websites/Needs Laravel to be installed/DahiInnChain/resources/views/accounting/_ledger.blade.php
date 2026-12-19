{{-- Dahiinn P4.S1 ID-0009 LOCKED R1 --}}
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); $dc = fn ($v) => $v >= 0 ? $m($v) . ' Dr' : $m(-$v) . ' Cr'; @endphp
<form method="GET" action="{{ route($route) }}" class="card" style="margin-bottom:14px">
    <div class="form-grid">
        <div class="field"><label for="account">Account</label>
            <select id="account" name="account" required><option value="">Choose</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @if ($account && $account->id === $a->id) selected @endif>{{ $a->data['code'] ?? '' }} - {{ $a->data['name'] ?? '' }}</option>@endforeach</select></div>
        <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
        <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
@if ($led)
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Date</th><th>Voucher</th><th>Narration</th><th class="right">Debit</th><th class="right">Credit</th><th class="right">Balance</th></tr></thead>
        <tbody>
        <tr><td colspan="5"><strong>Opening balance</strong></td><td class="right"><strong>{{ $dc($led['opening']) }}</strong></td></tr>
        @forelse ($led['rows'] as $row)
            <tr>
                <td>{{ $row['date'] }}</td>
                <td>@if ($row['voucher'])<a href="{{ route('records.show', ['register' => 'vouchers', 'id' => $row['voucher']->id]) }}">{{ $row['number'] }}</a>@endif</td>
                <td>{{ $row['narration'] }}@if ($row['memo'] !== '')<div class="muted">{{ $row['memo'] }}</div>@endif</td>
                <td class="right">{{ $row['debit'] ? $m($row['debit']) : '' }}</td><td class="right">{{ $row['credit'] ? $m($row['credit']) : '' }}</td><td class="right">{{ $dc($row['running']) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No entries in this period.</td></tr>
        @endforelse
        <tr><td colspan="5"><strong>Closing balance</strong></td><td class="right"><strong>{{ $dc($led['closing']) }}</strong></td></tr>
        </tbody>
    </table>
</div>
@else
<p class="muted">Choose an account to see its entries.</p>
@endif
