{{-- Dahiinn P7.S4 ID-0007 LOCKED R2 --}}
@extends('layouts.app')

@section('title', $label)

@section('content')
<h1>{{ $rep['title'] ?? $label }}</h1>
<form method="GET" action="{{ route('reports.' . $report) }}" class="card" style="margin-bottom:14px">
    <div class="grid">
        @if (in_array('from', $uses))<div><label for="from">From date</label><input id="from" type="date" name="from" value="{{ $p['from'] }}" required></div>@endif
        @if (in_array('to', $uses))<div><label for="to">To date</label><input id="to" type="date" name="to" value="{{ $p['to'] }}" required></div>@endif
        @if (in_array('day', $uses))<div><label for="day">Day</label><input id="day" type="date" name="day" value="{{ $p['day'] }}" required></div>@endif
        @if (in_array('asof', $uses))<div><label for="asof">As of</label><input id="asof" type="date" name="asof" value="{{ $p['asof'] }}" required></div>@endif
    </div>
    <div class="savebar"><button class="btn" type="submit">Show</button>
        <a class="btn" href="{{ route('reports.csv', ['report' => $report] + request()->query()) }}">Download as CSV file</a>
        <a class="btn" href="{{ route('reports.export') }}">Export Centre</a></div>
</form>
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($rep)
    @php
        $fmt = function ($v, $type) use ($cur) {
            if ($v === null) { return '-'; }
            return $type === 'money' ? \App\Support\Money::format((int) $v, $cur) : ($type === 'pct' ? ((int) $v) . '%' : ($type === 'int' ? number_format((int) $v) : e($v)));
        };
    @endphp
    <p class="muted">{{ $rep['note'] }}</p>
    <div class="card" style="margin-bottom:14px">
        @foreach ($rep['summary'] as $s)
            <span style="display:inline-block;margin:4px 18px 4px 0">{{ $s[0] }}: <strong>{!! $fmt($s[1], $s[2]) !!}</strong></span>
        @endforeach
    </div>
    @foreach ($rep['tables'] as $t)
        <h2 style="margin-top:18px">{{ $t['title'] }}</h2>
        <div class="table-wrap">
            <table class="list">
                <thead><tr>@foreach ($t['cols'] as $c)<th>{{ $c[0] }}</th>@endforeach</tr></thead>
                <tbody>
                @forelse ($t['rows'] as $row)
                    <tr>@foreach ($t['cols'] as $i => $c)<td>{!! $fmt($row[$i], !empty($t['typed']) && $i > 0 ? $row[3] : $c[1]) !!}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($t['cols']) }}" class="muted">Nothing in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endforeach
@endif
@endsection
