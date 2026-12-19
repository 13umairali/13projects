{{-- Dahiinn P1.S4 ID-0036 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Sensitive Access Log')

@section('content')
@php $keep = array_filter($f, fn ($v) => $v !== ''); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'activity']) }}">{{ \App\Support\T::module('activity') }}</a></div>
        <h1>Sensitive Access Log</h1>
    </div>
    @if ($canExport)<a class="btn" href="{{ route('sensitive.export', $keep) }}">CSV</a>@endif
</div>
<p class="muted">Each line says who saw, printed or exported a sensitive field (such as an ID number), when, and from which address. The values themselves are never stored here.</p>
<form method="GET" action="{{ route('sensitive.index') }}" class="toolbar">
    <div><label for="register">Register</label><select id="register" name="register"><option value="">All</option>@foreach ($registers as $k => $l)<option value="{{ $k }}" @selected($f['register'] === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label for="action">Action</label><select id="action" name="action"><option value="">All</option>@foreach (['view' => 'Seen in a list or page', 'reveal' => 'Opened in a form', 'print' => 'Printed', 'export' => 'Exported'] as $k => $l)<option value="{{ $k }}" @selected($f['action'] === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="grow"><label for="user">Person</label><input type="text" id="user" name="user" value="{{ $f['user'] }}"></div>
    <div><label for="from">From</label><input type="text" id="from" name="from" value="{{ $f['from'] }}" placeholder="YYYY-MM-DD" maxlength="10"></div>
    <div><label for="to">To</label><input type="text" id="to" name="to" value="{{ $f['to'] }}" placeholder="YYYY-MM-DD" maxlength="10"></div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time</th><th>Person</th><th>Register</th><th>Field</th><th>Action</th><th>Address</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="nowrap">{{ $fmt->dateTime($r->created_at, auth()->user()) }}</td>
                <td>{{ $r->user_name ?? '-' }}@if ($r->user_code)<div class="muted">{{ $r->user_code }}</div>@endif</td>
                <td>{{ $registers[$r->register] ?? $r->register }}<div class="muted small">{{ $r->record_id }}</div></td>
                <td><code>{{ $r->field }}</code></td><td>{{ $r->action }}</td><td>{{ $r->ip_address ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No sensitive values were opened yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $rows->links('pagination::bootstrap-4') }}
@endsection
