{{-- Dahiinn P8.S2 ID-0007 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Scoreboard')

@section('content')
<h1>Scoreboard</h1>
<p class="muted">Inspections and timed jobs for the days chosen. Averages are of the scores typed or ticked; nothing is calculated from other modules.</p>
<form method="GET" action="{{ route('standards.board') }}" class="card" style="margin-bottom:14px">
    <div class="grid">
        <div><label for="from">From date</label><input id="from" type="date" name="from" value="{{ $from }}" required></div>
        <div><label for="days">Days (up to 366)</label><input id="days" name="days" value="{{ $days }}" required></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Show</button>
        <a class="btn" href="{{ route('standards.inspect') }}">Do an inspection</a>
        <a class="btn" href="{{ route('reg.service_scores.index') }}">All inspections</a></div>
</form>
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($data)
    <div class="card" style="margin-bottom:14px">Period {{ $from }} to {{ $data['to'] }}: <strong>{{ $data['runs'] }}</strong> inspection(s), average score <strong>{{ $data['average'] === null ? '-' : $data['average'] . '%' }}</strong>.</div>
    <h2>Inspections by checklist</h2>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Checklist</th><th>Inspections</th><th>Average</th><th></th><th>Lowest</th><th>Last</th></tr></thead>
            <tbody>
            @forelse ($data['checklists'] as $c)
                <tr><td>{{ $c['name'] }}</td><td>{{ $c['runs'] }}</td><td>{{ $c['average'] === null ? '-' : $c['average'] . '%' }}</td>
                    <td style="width:160px"><div style="background:var(--line);border-radius:6px;height:10px"><div style="width:{{ (int) ($c['average'] ?? 0) }}%;background:linear-gradient(90deg,var(--brand-2),var(--brand));height:10px;border-radius:6px"></div></div></td>
                    <td>{{ $c['worst'] === null ? '-' : $c['worst'] . '%' }}</td><td>{{ $c['last'] === null ? '-' : $c['last'] . '%' }}</td></tr>
            @empty
                <tr><td colspan="6" class="muted">No checklists yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <h2 style="margin-top:18px">Timed jobs by standard</h2>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Standard</th><th>Target (min)</th><th>Jobs</th><th>Met</th><th>Missed</th><th>Met %</th><th>Average (min)</th></tr></thead>
            <tbody>
            @forelse ($data['timers'] as $t)
                <tr><td>{{ $t['name'] }}</td><td>{{ $t['target'] ?: '-' }}</td><td>{{ $t['count'] }}</td><td>{{ $t['met'] }}</td><td>{{ $t['missed'] }}</td>
                    <td>{{ $t['met_percent'] === null ? '-' : $t['met_percent'] . '%' }}</td><td>{{ $t['average_minutes'] ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="7" class="muted">No standards yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
