{{-- Dahiinn P7.S2 ID-0013 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Compare with competitors')

@section('content')
<h1>Compare with competitors</h1>
<p class="muted">Your rate for the room type (no rate plan) against the competitor rates you typed in at Competitor Rates.</p>
@include('revenue._form', ['action' => route('revenue.compare'), 'types' => $types, 'type' => $type, 'allTypes' => false, 'from' => $from, 'days' => $days, 'max' => 60])
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($rows)
    @php $cur = app(\App\Services\RecordService::class)->currency(); @endphp
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>My rate</th><th>Rates typed</th><th>Lowest</th><th>Average</th><th>Highest</th><th>Me against average</th></tr></thead>
            <tbody>
            @foreach ($rows as $r)
                <tr><td>{{ $r['date'] }}</td><td>{{ \App\Support\Money::format($r['mine'], $cur) }}</td><td>{{ $r['count'] }}</td>
                    <td>{{ $r['count'] ? \App\Support\Money::format($r['min'], $cur) : '-' }}</td><td>{{ $r['count'] ? \App\Support\Money::format($r['avg'], $cur) : '-' }}</td><td>{{ $r['count'] ? \App\Support\Money::format($r['max'], $cur) : '-' }}</td>
                    <td>{{ $r['diff'] === null ? '-' : (($r['diff'] > 0 ? '+' : '') . $r['diff'] . '%') }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
