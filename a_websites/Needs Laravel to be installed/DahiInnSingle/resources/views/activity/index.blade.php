{{-- Dahiinn P1.S4 ID-0030 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Activity Log')

@section('content')
@php $keep = array_filter($f, fn ($v) => $v !== ''); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'activity']) }}">{{ \App\Support\T::module('activity') }}</a></div>
        <h1>Activity Log</h1>
    </div>
    <div class="inline">
        @if ($can['print'])<a class="btn" href="{{ route('activity.print', $keep) }}" target="_blank" rel="noopener">Print</a>@endif
        @if ($can['export'])<a class="btn" href="{{ route('activity.export', $keep) }}">CSV</a>@endif
        @if ($can['verify'])
            <form method="POST" action="{{ route('activity.verify') }}" class="inline">@csrf<button class="btn" type="submit">Verify the log is intact</button></form>
        @endif
    </div>
</div>
<p class="muted">Every change is written here by the system and cannot be edited or deleted. Times are in your time zone. Values of sensitive fields are never written to this log.</p>
<form method="GET" action="{{ route('activity.index') }}" class="toolbar">
    <div class="grow"><label for="q">Action or subject</label><input type="search" id="q" name="q" value="{{ $f['q'] }}" placeholder="for example record.deleted"></div>
    <div><label for="user">Person</label><input type="text" id="user" name="user" value="{{ $f['user'] }}"></div>
    <div><label for="from">From</label><input type="text" id="from" name="from" value="{{ $f['from'] }}" placeholder="YYYY-MM-DD" maxlength="10"></div>
    <div><label for="to">To</label><input type="text" id="to" name="to" value="{{ $f['to'] }}" placeholder="YYYY-MM-DD" maxlength="10"></div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time</th><th>Person</th><th>Action</th><th>Subject</th><th>Details</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="nowrap">{{ $fmt->dateTime($r->created_at, auth()->user()) }}</td>
                <td>{{ $r->user_name ?? '-' }}@if ($r->user_code)<div class="muted">{{ $r->user_code }}</div>@endif</td>
                <td><code>{{ $r->action }}</code></td>
                <td>{{ $r->subject_type }}@if ($r->subject_id)<div class="muted small">{{ $r->subject_id }}</div>@endif</td>
                <td class="small">{{ \Illuminate\Support\Str::limit($r->details === 'null' ? '' : (string) $r->details, 160) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No activity matches.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $rows->links('pagination::bootstrap-4') }}
@endsection
