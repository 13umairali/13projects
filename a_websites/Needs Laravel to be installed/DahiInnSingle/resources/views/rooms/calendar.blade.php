{{-- Dahiinn P2.S1 ID-0013 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Inventory calendar')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'rooms']) }}">Rooms &amp; Rates</a></div>
        <h1>Inventory calendar</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('rooms.quote') }}">Price check</a></div>
</div>

@if (!$ready)
    <div class="card"><p>Choose one property in the top bar first. The calendar shows the rooms of a single property.</p></div>
@else
<form method="GET" action="{{ route('rooms.calendar') }}" class="toolbar">
    <div><label for="from">From</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
    <div><label for="days">Days</label>
        <select id="days" name="days">@foreach ([7, 14, 30, 60] as $n)<option value="{{ $n }}" @selected($days === $n)>{{ $n }}</option>@endforeach</select></div>
    <div><label for="plan">Rates for plan</label>
        <select id="plan" name="plan"><option value="">No plan</option>@foreach ($plans as $id => $t)<option value="{{ $id }}" @selected($plan === (string) $id)>{{ $t }}</option>@endforeach</select></div>
    <div><button class="btn" type="submit">Show</button></div>
    <div class="inline">
        <a class="btn btn-ghost" href="{{ route('rooms.calendar', ['from' => $prev, 'days' => $days, 'plan' => $plan]) }}">Earlier</a>
        <a class="btn btn-ghost" href="{{ route('rooms.calendar', ['from' => $next, 'days' => $days, 'plan' => $plan]) }}">Later</a>
    </div>
</form>

@if (count($grid['rows']) === 0)
    <div class="card"><p>No active room types yet. Add room types and rooms first.</p></div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Room type</th>@foreach ($grid['dates'] as $d)<th class="num">{{ substr($d, 5) }}</th>@endforeach</tr>
            </thead>
            <tbody>
            @foreach ($grid['rows'] as $row)
                <tr>
                    <td><strong>{{ $row['name'] }}</strong><div class="muted">{{ $row['total'] }} rooms @if ($row['unsellable']) ({{ $row['unsellable'] }} out of service)@endif</div></td>
                    @foreach ($grid['dates'] as $d)
                        @php $c = $row['cells'][$d]; @endphp
                        <td class="num">
                            @if ($c['stop'])<span class="badge badge-removed">Closed</span>@else<strong>{{ $c['available'] }}</strong>@if ($c['limit'] !== null)<div class="muted">limit {{ $c['limit'] }}</div>@endif @endif
                            <div class="muted" title="{{ $c['source'] }}">{{ \App\Support\Money::format($c['rate'], $currency) }}</div>
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="muted">Rooms shown are the ones still free to sell. Bookings arrive in sub-phase 2.2, so nothing is booked yet.</p>

    @if ($canEdit)
    <form method="POST" action="{{ route('rooms.calendar.save') }}" class="card" style="margin-top:14px">
        @csrf
        <input type="hidden" name="days" value="{{ $days }}">
        <input type="hidden" name="plan" value="{{ $plan }}">
        <h3>Close, open or limit sales</h3>
        <div class="form-grid">
            <div class="field"><label for="s_type">Room type</label>
                <select id="s_type" name="room_type">@foreach ($types as $id => $t)<option value="{{ $id }}" @selected(old('room_type') === (string) $id)>{{ $t }}</option>@endforeach</select></div>
            <div class="field"><label for="s_from">From</label><input type="date" id="s_from" name="from" value="{{ old('from', $from) }}"></div>
            <div class="field"><label for="s_to">To</label><input type="date" id="s_to" name="to" value="{{ old('to', $from) }}"></div>
            <div class="field"><label for="s_mode">Action</label>
                <select id="s_mode" name="mode"><option value="stop">Close (stop sell)</option><option value="open">Open (remove settings)</option><option value="limit">Sell at most</option></select></div>
            <div class="field"><label for="s_limit">Rooms (for "Sell at most")</label><input type="number" id="s_limit" name="limit" min="0" value="{{ old('limit') }}"></div>
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit">Apply</button></div>
    </form>
    @endif
@endif
@endif
@endsection
