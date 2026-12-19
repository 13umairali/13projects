{{-- Dahiinn P5.S4 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Warranty')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.assets.index') }}">Assets</a></div>
        <h1>Warranty</h1>
    </div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Asset</th><th>Warranty until</th><th>State</th><th class="right">Days left</th></tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr><td><a href="{{ route('records.show', ['register' => 'assets', 'id' => $row['asset']->id]) }}">{{ $row['asset']->title }}</a></td>
                <td>{{ $row['asset']->data['warranty_until'] ?? '' }}</td>
                <td>{{ ['active' => 'valid', 'ending' => 'ends soon', 'expired' => 'ended', 'none' => '-'][$row['state']] }}</td>
                <td class="right">{{ $row['days'] }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No asset has a warranty date.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<h3 style="margin-top:18px">Open work orders on assets under warranty ({{ count($orders) }})</h3>
@forelse ($orders as $o)
    <div><a href="{{ route('records.show', ['register' => 'work_orders', 'id' => $o->id]) }}">{{ $o->title }}</a></div>
@empty
    <p class="muted">None.</p>
@endforelse
<p class="muted">"Ends soon" means 60 days or less. Ask the vendor to fix a problem on an asset under warranty before paying for the repair.</p>
@endsection
