{{-- Dahiinn P6.S3 ID-0012 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Invoices')

@section('content')
<h1>Invoices</h1>
@include('subscription._tabs', ['active' => 'invoices'])
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Number</th><th>Plan</th><th>Issued</th><th>Due</th><th>Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $i)
            <tr><td>{{ $i->number }}</td><td>{{ $i->plan_name }} ({{ $i->billing_period }})</td><td>{{ $i->issued_on }}</td><td>{{ $i->due_on }}</td>
                <td>{{ \App\Support\Money::format((int) $i->amount_minor, $i->currency_code) }}@if ($i->discount_percent > 0)<div class="muted">{{ $i->discount_percent }}% discount</div>@endif</td>
                <td>{{ $i->status }}@if ($i->paid_on) on {{ $i->paid_on }}@endif</td>
                <td>@if ($i->status === 'open')<form method="POST" action="{{ route('subscription.invoices.void', ['id' => $i->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Cancel</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="7" class="muted">No invoice yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">Pay an open invoice with the way you chose on the Payment method page ({{ count($methods) }} saved). Dahiinn does not take the money itself: the platform owner confirms it.</p>
@endsection
