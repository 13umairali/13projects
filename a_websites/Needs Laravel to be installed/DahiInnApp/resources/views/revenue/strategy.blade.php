{{-- Dahiinn P7.S2 ID-0011 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Rate suggestions')

@section('content')
<h1>Rate suggestions</h1>
<p class="muted">Your Rate Strategy rules look at the occupancy of each date and suggest a rate. Nothing changes by itself: press "Write the suggestions as rates" to save them as one-day rates for one room type.</p>
@include('revenue._form', ['action' => route('revenue.strategy'), 'types' => $types, 'type' => $type, 'allTypes' => true, 'from' => $from, 'days' => $days, 'max' => 60])
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($plan)
    @php $cur = app(\App\Services\RecordService::class)->currency(); $changes = count(array_filter($plan['rows'], fn ($r) => $r['change'])); @endphp
    <p>{{ $plan['rules'] }} active rule(s). {{ $changes }} date(s) with a different suggested rate.</p>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Room type</th><th>Occupancy</th><th>Rate now</th><th>Rule that fits</th><th>Suggested</th></tr></thead>
            <tbody>
            @forelse ($plan['rows'] as $row)
                <tr><td>{{ $row['date'] }}</td><td>{{ $row['type_name'] }}</td><td>{{ $row['occupancy'] }}%</td><td>{{ \App\Support\Money::format($row['current'], $cur) }}</td><td>{{ $row['rule'] }}</td>
                    <td>{{ $row['change'] ? \App\Support\Money::format($row['suggested'], $cur) : '-' }}</td></tr>
            @empty
                <tr><td colspan="6" class="muted">No room type with rooms.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($type !== '' && $changes > 0)
        <form method="POST" action="{{ route('revenue.strategy.apply') }}" class="inline" style="margin-top:12px">@csrf
            <input type="hidden" name="room_type" value="{{ $type }}"><input type="hidden" name="from" value="{{ $from }}"><input type="hidden" name="days" value="{{ $days }}">
            <button class="btn btn-primary" type="submit" data-confirm="Write {{ $changes }} one-day rate(s)?">Write the suggestions as rates</button></form>
    @elseif ($changes > 0)
        <p class="muted">To write the suggestions, choose one room type above.</p>
    @endif
@endif
@endsection
