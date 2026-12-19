{{-- Dahiinn P4.S3 ID-0010 LOCKED R2 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>{{ $title }}</h1>
    </div>
</div>
<p class="muted">The documents come from Billing and Purchasing. Posting makes one voucher in the books for the document; a document whose voucher is reversed can be posted again.</p>
@foreach ($sections as $sec)
<div class="card" style="margin-bottom:14px">
    <div class="head" style="margin-bottom:8px"><h3>{{ $sec['label'] }}</h3>
    @if ($canAdd && $sec['unposted'] > 0)
        <form method="POST" action="{{ route('accounting.post') }}" class="inline">@csrf<input type="hidden" name="register" value="{{ $sec['register'] }}"><input type="hidden" name="id" value="all"><button class="btn" type="submit">Post all not yet posted ({{ $sec['unposted'] }})</button></form>
    @endif
    </div>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Number</th><th>Date</th><th>For</th><th class="right">Amount</th><th>In the books</th></tr></thead>
            <tbody>
            @forelse ($sec['rows'] as $row)
                <tr>
                    <td><a href="{{ route('records.show', ['register' => $row['register'], 'id' => $row['doc']->id]) }}">{{ $row['number'] }}</a></td>
                    <td>{{ $row['date'] }}</td><td>{{ $row['party'] }}</td><td class="right">{{ $m($row['amount']) }}</td>
                    <td>
                        @if ($row['posted'])
                            <a href="{{ route('records.show', ['register' => 'vouchers', 'id' => $row['posted']->data['voucher']]) }}">Posted</a>
                        @elseif ($canAdd)
                            <form method="POST" action="{{ route('accounting.post') }}" class="inline">@csrf<input type="hidden" name="register" value="{{ $row['register'] }}"><input type="hidden" name="id" value="{{ $row['doc']->id }}"><button class="btn" type="submit">Post</button></form>
                        @else
                            Not posted
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Nothing here yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endforeach
@endsection
