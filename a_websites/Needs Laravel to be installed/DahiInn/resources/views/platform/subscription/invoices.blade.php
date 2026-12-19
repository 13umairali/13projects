{{-- Dahiinn P6.S3 ID-0017 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Billing invoices')

@section('content')
<h1>Billing</h1>
@include('platform._nav', ['active' => 'subscription'])
@include('platform.subscription._tabs', ['a' => 'invoices'])
<p class="muted">When a hotel has paid an open invoice, press "Confirm payment". That records the payment (referral and network shares are credited), activates the plan and sets the paid period.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Number</th><th>Hotel</th><th>Plan</th><th>Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $i)
            <tr><td>{{ $i->number }}<div class="muted">{{ $i->issued_on }}</div></td><td>{{ $names[$i->hotel_account_id] ?? '' }}</td><td>{{ $i->plan_name }} ({{ $i->billing_period }})</td>
                <td>{{ \App\Support\Money::format((int) $i->amount_minor, $i->currency_code) }}</td><td>{{ $i->status }}@if ($i->paid_on) on {{ $i->paid_on }}@endif</td>
                <td>@if ($i->status === 'open')
                    <form method="POST" action="{{ route('platform.subscription.invoices.pay', ['id' => $i->id]) }}" class="inline">@csrf<input type="date" name="paid_on" value="{{ date('Y-m-d') }}" required><input name="reference" placeholder="Reference"><button class="btn btn-primary" type="submit">Confirm payment</button></form>
                    <form method="POST" action="{{ route('platform.subscription.invoices.void', ['id' => $i->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Cancel</button></form>
                @endif</td></tr>
        @empty
            <tr><td colspan="6" class="muted">No invoice yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
