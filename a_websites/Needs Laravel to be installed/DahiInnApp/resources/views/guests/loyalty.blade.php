{{-- Dahiinn P2.S3 ID-0013 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Loyalty balances')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ \App\Support\Registers::url('loyalty') }}">Loyalty</a></div>
        <h1>Balances and tiers</h1>
    </div>
</div>
<div class="card" style="margin-bottom:14px"><p style="margin:0">Tiers: @foreach ($tiers as $name => $min){{ ucfirst($name) }} from {{ number_format($min) }} points{{ $loop->last ? '.' : ', ' }}@endforeach Points are added and used as entries on the Loyalty list; a balance cannot go below zero.</p></div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Guest</th><th class="right">Points</th><th>Tier</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td><a href="{{ route('records.show', ['register' => 'guests', 'id' => $r['id']]) }}">{{ $r['name'] }}</a></td><td class="right">{{ number_format($r['points']) }}</td><td>{{ $r['tier'] === 'none' ? '-' : ucfirst($r['tier']) }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">No loyalty entries yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">The 200 guests with the most points are shown.</p>
@endsection
