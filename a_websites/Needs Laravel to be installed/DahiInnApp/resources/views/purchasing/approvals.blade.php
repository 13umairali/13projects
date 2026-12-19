{{-- Dahiinn P3.S3 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'purchasing']) }}">Purchasing &amp; Suppliers</a></div>
        <h1>Approvals</h1>
    </div>
</div>
<h2>Purchase requests waiting</h2>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Number</th><th>Item</th><th class="right">Quantity</th><th>Asked by</th><th>Needed by</th><th></th></tr></thead>
        <tbody>
        @forelse ($requests as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'purchase_requests', 'id' => $r->id]) }}">{{ $r->data['number'] ?? '' }}</a></td>
                <td>{{ $names['items'][$r->data['item'] ?? ''] ?? '-' }}</td><td class="right">{{ $r->data['quantity'] ?? '' }}</td>
                <td>{{ $r->data['requested_by'] ?? '' }}</td><td>{{ $r->data['needed_by'] ?? '' }}</td>
                <td class="right">
                    @if ($canApprove)
                    <form method="POST" action="{{ route('purchasing.request.approve', ['id' => $r->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Approve</button></form>
                    <form method="POST" action="{{ route('purchasing.request.reject', ['id' => $r->id]) }}" class="inline">@csrf<input type="text" name="reason" placeholder="Reason" maxlength="190" required aria-label="Reason for rejecting"><button class="btn btn-danger" type="submit">Reject</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No requests are waiting.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<h2 style="margin-top:24px">Purchase orders waiting</h2>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Number</th><th>Supplier</th><th>Expected</th><th class="right">Total</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'purchase_orders', 'id' => $o->id]) }}">{{ $o->data['number'] ?? '' }}</a></td>
                <td>{{ $names['suppliers'][$o->data['supplier'] ?? ''] ?? '-' }}</td><td>{{ $o->data['expected_date'] ?? '' }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($o->data['total'] ?? 0), $currency) }}</td>
                <td class="right">
                    @if ($canApprove)
                    <form method="POST" action="{{ route('purchasing.order.approve', ['id' => $o->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Approve</button></form>
                    <form method="POST" action="{{ route('purchasing.order.back', ['id' => $o->id]) }}" class="inline">@csrf<button class="btn" type="submit">Send back</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No orders are waiting.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if (!$canApprove)<p class="muted">Approving needs a purchasing manager (permission "approve").</p>@endif
@endsection
