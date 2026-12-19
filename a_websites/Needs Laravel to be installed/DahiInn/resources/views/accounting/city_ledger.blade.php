{{-- Dahiinn P4.S3 ID-0011 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'City Ledger')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>City Ledger</h1>
    </div>
</div>
<p class="muted">What companies owe the hotel: invoices charged to a company (a company window paid by the method "Other"), less credit notes and receipts. Only invoices that are posted count.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Company</th><th class="right">Billed</th><th class="right">Credit notes</th><th class="right">Received</th><th class="right">Owes</th><th class="right">Credit limit</th></tr></thead>
        <tbody>
        @forelse ($cl['rows'] as $row)
            <tr><td>{{ $row['company']->data['name'] ?? $row['company']->title }}@if ($row['over']) <strong>(over the limit)</strong>@endif</td><td class="right">{{ $m($row['billed']) }}</td><td class="right">{{ $m($row['credited']) }}</td><td class="right">{{ $m($row['received']) }}</td><td class="right">{{ $m($row['balance']) }}</td><td class="right">{{ $row['limit'] ? $m($row['limit']) : '' }}</td></tr>
        @empty
            <tr><td colspan="6" class="muted">No company owes anything on the city ledger.</td></tr>
        @endforelse
        <tr><td><strong>Total</strong></td><td class="right"><strong>{{ $m($cl['billed']) }}</strong></td><td class="right"><strong>{{ $m($cl['credited']) }}</strong></td><td class="right"><strong>{{ $m($cl['received']) }}</strong></td><td class="right"><strong>{{ $m($cl['balance']) }}</strong></td><td></td></tr>
        </tbody>
    </table>
</div>
<p>The account 1110 City Ledger in the books shows <strong>{{ $m($cl['book']) }}</strong>@if ($cl['book'] !== $cl['balance']) (it differs from the companies above when vouchers were typed by hand).@else (the same).@endif</p>
@if ($canAdd)
<form method="POST" action="{{ route('accounting.city_receipt') }}" class="card" style="margin-bottom:14px">
    @csrf
    <h3>Receive a payment from a company</h3>
    <div class="form-grid">
        <div class="field"><label for="company">Company</label><select id="company" name="company" required><option value="">Choose</option>@foreach ($cl['rows'] as $row)@if ($row['balance'] > 0)<option value="{{ $row['company']->id }}">{{ $row['company']->data['name'] ?? $row['company']->title }} - owes {{ $m($row['balance']) }}</option>@endif @endforeach</select></div>
        <div class="field"><label for="date">Date</label><input type="date" id="date" name="date" value="{{ old('date', $today) }}" max="{{ $today }}" required></div>
        <div class="field"><label for="amount">Amount</label><input type="text" id="amount" name="amount" value="{{ old('amount') }}" size="12" required></div>
        <div class="field"><label for="method">Received</label><select id="method" name="method"><option value="bank">In the bank</option><option value="cash">In cash</option></select></div>
        <div class="field"><label for="reference">Reference</label><input type="text" id="reference" name="reference" value="{{ old('reference') }}" maxlength="120"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Post the receipt</button></div>
    <p class="muted">Debit cash or bank, credit 1110 City Ledger. Choose the property in the top bar first.</p>
</form>
@endif
@endsection
