{{-- Dahiinn P7.S1 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Rate and availability push')

@section('content')
<h1>Rate &amp; availability push</h1>
<p class="muted">Dahiinn is not connected to any booking site. Here you prepare what a channel should show (free rooms and rate for each mapped room and date), download it as a file, upload it in the channel's own extranet, and mark it as sent.</p>
<form method="GET" action="{{ route('channel.push') }}" class="card" style="margin-bottom:14px">
    <div class="grid">
        <div><label for="channel">Channel</label>
            <select id="channel" name="channel" required><option value="">Choose</option>@foreach ($channels as $c)<option value="{{ $c->id }}" {{ $ch && $ch->id === $c->id ? "selected" : "" }}>{{ $c->title }}</option>@endforeach</select></div>
        <div><label for="from">From date</label><input id="from" type="date" name="from" value="{{ $from }}" required></div>
        <div><label for="days">Days (1 to 366)</label><input id="days" name="days" value="{{ $days }}" required></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Preview</button></div>
</form>
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($preview)
    @php
        $byRoom = [];
        foreach ($preview['rows'] as $row) { $byRoom[$row['room_code'] . '|' . $row['rate_code'] . '|' . $row['room_type']][] = $row; }
        $cur = app(\App\Services\RecordService::class)->currency();
    @endphp
    <div class="card" style="margin-bottom:14px">
        <p><strong>{{ count($preview['rows']) }}</strong> rows for {{ $preview['maps'] }} mapped room(s). Checksum {{ substr($preview['checksum'], 0, 10) }}.</p>
        @if ($preview['maps'] === 0)<p class="muted">This channel has no active mapping yet: add one under Mapping.</p>@endif
        @foreach ($byRoom as $key => $list)
            @php [$rc, $rr, $rt] = explode('|', $key, 3); @endphp
            <h4>{{ $rt }} = {{ $rc }}{{ $rr !== '' ? ' / ' . $rr : '' }}</h4>
            <div class="table-wrap"><table class="list"><thead><tr><th>Date</th><th>Free rooms</th><th>Rate</th><th>Min. stay</th><th>Stop sell</th></tr></thead><tbody>
            @foreach (array_slice($list, 0, 14) as $row)
                <tr><td>{{ $row['date'] }}</td><td>{{ $row['available'] }}</td><td>{{ \App\Support\Money::format($row['rate_minor'], $cur) }}</td><td>{{ $row['min_stay'] }}</td><td>{{ $row['stop_sell'] ? 'yes' : '' }}</td></tr>
            @endforeach
            </tbody></table></div>
            @if (count($list) > 14)<p class="muted">The first 14 days are shown; the file has all {{ count($list) }}.</p>@endif
        @endforeach
        <form method="POST" action="{{ route('channel.push.prepare') }}" class="inline">@csrf
            <input type="hidden" name="channel" value="{{ $ch->id }}"><input type="hidden" name="from" value="{{ $from }}"><input type="hidden" name="days" value="{{ $days }}">
            <button class="btn btn-primary" type="submit">Prepare the push (write it to the log)</button></form>
        <a class="btn" href="{{ route('channel.push.download', ['channel' => $ch->id, 'from' => $from, 'days' => $days]) }}">Download the file</a>
    </div>
@endif
<h3>Latest pushes</h3>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>When (UTC)</th><th>Dates</th><th>Rows</th><th>Status</th><th>Result</th><th></th></tr></thead>
        <tbody>
        @forelse ($recent as $l)
            <tr><td>{{ $l->data['at'] ?? '' }}</td><td>{{ $l->data['from'] ?? '' }} to {{ $l->data['to'] ?? '' }}</td><td>{{ $l->data['rows'] ?? '' }}</td><td>{{ $l->data['status'] ?? '' }}</td><td>{{ $l->data['message'] ?? '' }}</td>
                <td>@if (($l->data['status'] ?? '') === 'prepared')<form method="POST" action="{{ route('channel.push.sent', ['id' => $l->id]) }}" class="inline">@csrf<button class="btn" type="submit">Mark as sent</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="6" class="muted">No push prepared yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
