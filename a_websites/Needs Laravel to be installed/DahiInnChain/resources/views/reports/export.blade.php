{{-- Dahiinn P7.S4 ID-0008 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Export Centre')

@section('content')
<h1>Export Centre</h1>
<p class="muted">Every report as a CSV file that opens in Excel. Choose the dates, then download. Each download is written to the audit trail.</p>
<form method="GET" action="{{ route('reports.export') }}" class="card" style="margin-bottom:14px">
    <div class="grid">
        <div><label for="from">From date</label><input id="from" type="date" name="from" value="{{ $from }}" required></div>
        <div><label for="to">To date</label><input id="to" type="date" name="to" value="{{ $to }}" required></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Use these dates</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Report</th><th>Dates used</th><th></th></tr></thead>
        <tbody>
        @foreach ($list as $key => $r)
            @php
                $uses = $r[2];
                $q = in_array('from', $uses) ? ['from' => $from, 'to' => $to] : (in_array('day', $uses) ? ['day' => $to] : ['asof' => $to]);
                $text = in_array('from', $uses) ? $from . ' to ' . $to : $to;
            @endphp
            <tr><td><a href="{{ route('reports.' . $key, $q) }}">{{ $r[0] }}</a></td><td>{{ $text }}</td><td><a class="btn" href="{{ route('reports.csv', ['report' => $key] + $q) }}">Download CSV</a></td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
