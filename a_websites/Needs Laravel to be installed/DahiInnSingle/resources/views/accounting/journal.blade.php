{{-- Dahiinn P4.S1 ID-0013 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'New journal voucher')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ \App\Support\Registers::url('vouchers') }}">Journal Vouchers</a></div>
        <h1>New journal voucher</h1>
    </div>
</div>
<form method="POST" action="{{ route('accounting.journal.post') }}" class="card">
    @csrf
    <div class="form-grid">
        <div class="field"><label for="date">Date</label><input type="date" id="date" name="date" value="{{ old('date', $today) }}" max="{{ $today }}" required></div>
        <div class="field"><label for="narration">Narration (what this is for)</label><input type="text" id="narration" name="narration" value="{{ old('narration') }}" maxlength="190" required></div>
        <div class="field"><label for="reference">Reference</label><input type="text" id="reference" name="reference" value="{{ old('reference') }}" maxlength="120"></div>
    </div>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Account</th><th>Debit</th><th>Credit</th><th>Memo</th></tr></thead>
            <tbody>
            @for ($i = 0; $i < 6; $i++)
                <tr>
                    <td><select name="account[]" aria-label="Account {{ $i + 1 }}"><option value="">-</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @if (old('account.' . $i) === $a->id) selected @endif>{{ $a->data['code'] ?? '' }} - {{ $a->data['name'] ?? '' }}</option>@endforeach</select></td>
                    <td><input type="text" name="debit[]" value="{{ old('debit.' . $i) }}" size="12" aria-label="Debit {{ $i + 1 }}"></td>
                    <td><input type="text" name="credit[]" value="{{ old('credit.' . $i) }}" size="12" aria-label="Credit {{ $i + 1 }}"></td>
                    <td><input type="text" name="memo[]" value="{{ old('memo.' . $i) }}" maxlength="120" aria-label="Memo {{ $i + 1 }}"></td>
                </tr>
            @endfor
            </tbody>
        </table>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Post the voucher</button></div>
    <p class="muted">Leave unused rows empty. Total debit must equal total credit. A posted voucher cannot be edited: it is reversed by a new voucher. Opening balances are entered here too (use the account "Opening Balance Equity" for the other side).</p>
</form>
@endsection
