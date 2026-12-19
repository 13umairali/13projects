{{-- Dahiinn P6.S2 ID-0012 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'My hotels')

@section('content')
<h1>My hotels</h1>
@include('network._tabs', ['active' => 'hotels', 'type' => $type])
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Hotel</th><th>Plan</th><th>Status</th><th>Paid so far</th><th>You earned</th></tr></thead>
        <tbody>
        @forelse ($rows as $h)
            <tr><td>{{ $h['name'] }}</td><td>{{ $h['plan'] }}</td><td>{{ $h['status'] }}</td>
                <td>@forelse ($h['paid'] as $c => $m){{ \App\Support\Money::format($m, $c) }} @empty - @endforelse</td>
                <td>@forelse ($h['earned'] as $c => $m){{ \App\Support\Money::format($m, $c) }} @empty - @endforelse</td></tr>
        @empty
            <tr><td colspan="5" class="muted">No hotel is linked to you yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
