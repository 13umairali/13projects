{{-- Dahiinn P3.S3 ID-0010 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Goods receipt')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'purchasing']) }}">Purchasing &amp; Suppliers</a></div>
        <h1>Goods receipt</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('goods_receipts') }}">Past receipts</a></div>
</div>
<form method="GET" action="{{ route('purchasing.receipt') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid">
        <div class="field"><label for="po">Order to receive (approved or partly received)</label>
            <select id="po" name="po" required><option value="">Choose</option>@foreach ($orders as $o)<option value="{{ $o->id }}" @if ($po && $po->id === $o->id) selected @endif>{{ $o->data['number'] ?? '' }} - {{ $suppliers[$o->data['supplier'] ?? ''] ?? '' }}</option>@endforeach</select></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Show the order</button></div>
</form>
@if ($po)
<form method="POST" action="{{ route('purchasing.receipt.post', ['id' => $po->id]) }}" class="card">
    @csrf
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Item</th><th class="right">Ordered</th><th class="right">Still to come</th><th>Received now</th><th>Batch</th><th>Expiry</th></tr></thead>
            <tbody>
            @foreach ($lines as $row)
                @php $tr = !empty($row['item']->data['track_batches']); $lid = $row['line']->id; @endphp
                <tr>
                    <td>{{ $row['item']->title ?? '-' }}</td><td class="right">{{ $row['line']->data['quantity'] }}</td><td class="right">{{ $row['left'] }}</td>
                    <td><input type="number" min="0" max="{{ $row['left'] }}" name="qty[{{ $lid }}]" value="{{ old('qty.' . $lid) }}" aria-label="Received now"></td>
                    <td>@if ($tr)<input type="text" name="batch[{{ $lid }}]" maxlength="60" value="{{ old('batch.' . $lid) }}" aria-label="Batch number">@else <span class="muted">-</span> @endif</td>
                    <td>@if ($tr)<input type="date" name="expiry[{{ $lid }}]" value="{{ old('expiry.' . $lid) }}" aria-label="Expiry date">@else <span class="muted">-</span> @endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="field"><label for="note">Delivery note number (optional)</label><input type="text" id="note" name="note" maxlength="120" value="{{ old('note') }}"></div>
    @if ($canAdd)
        <div class="savebar"><button class="btn btn-primary" type="submit">Receive into the stock</button></div>
        <p class="muted">Every line you fill in goes into the stock of the order's store at the order price. Leave a line empty if it did not come. Items with batches need the batch number and expiry date.</p>
    @endif
</form>
@endif
@endsection
