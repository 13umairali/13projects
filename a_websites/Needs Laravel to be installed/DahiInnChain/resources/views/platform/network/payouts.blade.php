{{-- Dahiinn P6.S2 ID-0020 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Network payouts')

@section('content')
<h1>Network</h1>
@include('platform._nav', ['active' => 'network'])
@include('platform.network._tabs', ['a' => 'payouts'])
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Asked on</th><th>Who</th><th>Amount</th><th>Pay to</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $p)
            <tr><td>{{ substr((string) $p->requested_at, 0, 10) }}</td>
                <td>{{ $p->owner_type === 'account' ? ($accounts[$p->owner_id] ?? '') : (($networks[$p->owner_id] ?? '') . ' (network)') }}</td>
                <td>{{ \App\Support\Money::format((int) $p->amount_minor, $p->currency_code) }}</td><td>{{ $p->method }}</td><td>{{ $p->status }}</td>
                <td>@if ($p->status === 'requested')
                    <form method="POST" action="{{ route('platform.network.payouts.do', ['id' => $p->id, 'do' => 'pay']) }}" class="inline">@csrf<input name="note" placeholder="Note"><button class="btn btn-primary" type="submit">Mark paid</button></form>
                    <form method="POST" action="{{ route('platform.network.payouts.do', ['id' => $p->id, 'do' => 'reject']) }}" class="inline">@csrf<input name="note" placeholder="Reason"><button class="btn btn-danger" type="submit">Reject</button></form>
                @endif</td></tr>
        @empty
            <tr><td colspan="6" class="muted">No payout request.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
