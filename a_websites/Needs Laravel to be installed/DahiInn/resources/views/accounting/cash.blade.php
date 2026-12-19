{{-- Dahiinn P4.S1 ID-0014 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); $route = ['receipt' => 'receipts', 'payment' => 'payments', 'expense' => 'expenses'][$kind]; @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>{{ $title }}</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('accounting.bank_book') }}">Bank &amp; Cash Book</a><a class="btn" href="{{ \App\Support\Registers::url('vouchers') }}">All vouchers</a></div>
</div>
@if ($canAdd)
<form method="POST" action="{{ route('accounting.cash.post', ['kind' => $kind]) }}" class="card" style="margin-bottom:14px">
    @csrf
    <div class="form-grid">
        <div class="field"><label for="date">Date</label><input type="date" id="date" name="date" value="{{ old('date', $today) }}" max="{{ $today }}" required></div>
        <div class="field"><label for="cash">{{ $kind === 'receipt' ? 'Received into' : 'Paid from' }}</label>
            <select id="cash" name="cash" required><option value="">Choose</option>@foreach ($cash as $a)<option value="{{ $a->id }}" @if (old('cash') === $a->id) selected @endif>{{ $a->data['code'] ?? '' }} - {{ $a->data['name'] ?? '' }}</option>@endforeach</select></div>
        <div class="field"><label for="other">{{ ['receipt' => 'Received for (account credited)', 'payment' => 'Paid for (account debited)', 'expense' => 'Expense account'][$kind] }}</label>
            <select id="other" name="other" required><option value="">Choose</option>@foreach ($others as $a)<option value="{{ $a->id }}" @if (old('other') === $a->id) selected @endif>{{ $a->data['code'] ?? '' }} - {{ $a->data['name'] ?? '' }}</option>@endforeach</select></div>
        <div class="field"><label for="amount">Amount</label><input type="text" id="amount" name="amount" value="{{ old('amount') }}" size="12" required></div>
        <div class="field"><label for="narration">Narration</label><input type="text" id="narration" name="narration" value="{{ old('narration') }}" maxlength="190" required></div>
        <div class="field"><label for="reference">Reference (cheque, receipt no.)</label><input type="text" id="reference" name="reference" value="{{ old('reference') }}" maxlength="120"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Post the {{ strtolower($title === 'Expenses' ? 'expense' : rtrim($title, 's')) }}</button></div>
    <p class="muted">@if ($kind === 'receipt')Debit the cash or bank account, credit the account you choose.@else Debit the account you choose, credit the cash or bank account.@endif A posted voucher is corrected by reversing it.</p>
</form>
@endif
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Voucher</th><th>Date</th><th>Narration</th><th class="right">Amount</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($recent as $v)
            <tr><td><a href="{{ route('records.show', ['register' => 'vouchers', 'id' => $v->id]) }}">{{ $v->data['number'] ?? '' }}</a></td><td>{{ $v->data['date'] ?? '' }}</td><td>{{ $v->data['narration'] ?? '' }}</td>
                <td class="right">{{ $m($v->data['total'] ?? 0) }}</td><td>{{ ucfirst($v->data['status'] ?? '') }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">Nothing posted yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
