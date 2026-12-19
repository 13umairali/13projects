{{-- Dahiinn P6.S3 ID-0010 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Plan')

@section('content')
<h1>Subscription &amp; Billing</h1>
@include('subscription._tabs', ['active' => 'plan'])
<div class="card" style="margin-bottom:14px">
    <p>Your plan: <strong>{{ $plan->name ?? 'none' }}</strong></p>
    <p>Status: <strong>{{ $state['label'] }}</strong>@if ($state['ends'] !== '') until {{ $state['ends'] }}@endif</p>
    @if (($account->discount_percent ?? 0) > 0)<p>Your discount: {{ $account->discount_percent }}%</p>@endif
    @if ($open)<p>Open invoice: <a href="{{ route('subscription.invoices') }}">{{ $open->number }}</a> for {{ \App\Support\Money::format((int) $open->amount_minor, $open->currency_code) }}. Pay it; the platform owner confirms the payment.</p>@endif
</div>
<h3>Choose a plan</h3>
<p class="muted">Choosing a plan (or renewing yours) makes an invoice. The plan starts when the platform owner confirms your payment.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Plan</th><th>Price</th><th>Properties</th><th>Rooms</th><th>Users</th><th></th></tr></thead>
        <tbody>
        @foreach ($plans as $p)
            <tr><td>{{ $p->name }}@if ($p->description)<div class="muted">{{ $p->description }}</div>@endif</td>
                <td>{{ \App\Support\Money::format((int) $p->price_minor, $p->currency_code) }} / {{ $p->billing_period }}</td>
                <td>{{ $p->max_properties ?? 'unlimited' }}</td><td>{{ $p->max_rooms ?? 'unlimited' }}</td><td>{{ $p->max_users ?? 'unlimited' }}</td>
                <td><form method="POST" action="{{ route('subscription.plan.choose') }}" class="inline">@csrf<input type="hidden" name="plan" value="{{ $p->id }}"><button class="btn btn-primary" type="submit">{{ ($plan->id ?? '') === $p->id ? 'Renew' : 'Choose' }}</button></form></td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
