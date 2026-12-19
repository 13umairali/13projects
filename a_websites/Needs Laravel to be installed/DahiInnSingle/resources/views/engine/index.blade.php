{{-- Dahiinn P8.S6 ID-0012 LOCKED R1 --}}
{{-- Dahiinn P8.S6 ID-0016 LOCKED R3 --}}
@extends('layouts.app')

@section('title', $reg['label'])

@section('content')
@php
    $q = array_filter(['q' => $f['q'], 'trash' => $f['trash'] ?: null, 'sort' => $f['sort'], 'dir' => $f['dir']], fn ($v) => $v !== null && $v !== '');
    $key = $reg['key'];
    $arrow = fn ($n) => $f['sort'] === $n ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    $sortUrl = fn ($n) => request()->fullUrlWithQuery(['sort' => $n, 'dir' => ($f['sort'] === $n && $f['dir'] === 'asc') ? 'desc' : 'asc', 'page' => null]);
@endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => $reg['module']]) }}">{{ \App\Support\T::module($reg['module']) }}</a></div>
        <h1>{{ $reg['label'] }}@if ($f['trash']) <span class="badge badge-removed">Trash</span>@endif</h1>
    </div>
    <div class="inline">
        @if ($can['add'] && !$f['trash'])<a class="btn btn-primary" href="{{ route('records.create', ['register' => $key]) }}">+ Add {{ $reg['singular'] }}</a>@endif
        @foreach (($reg['links'] ?? []) as $extra)<a class="btn" href="{{ route($extra[1]) }}">{{ $extra[0] }}</a>@endforeach
        @if ($can['import'])<a class="btn" href="{{ route('records.import', ['register' => $key]) }}">Import</a>@endif
        @if ($can['print'])
            <details class="printbox">
                <summary class="btn">Print</summary>
                <form class="printform card" method="GET" action="{{ route('records.print', ['register' => $key]) }}" target="_blank" data-printform>
                    @if (!empty($f['q']))<input type="hidden" name="q" value="{{ $f['q'] }}">@endif
                    <input type="hidden" name="ids" value="" data-print-ids>
                    <div class="field">
                        <label for="pr-content">What to print</label>
                        <select id="pr-content" name="content">
                            <option value="list">The list</option>
                            <option value="charts">The charts</option>
                            <option value="both">Charts and list</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="pr-period">Period</label>
                        <select id="pr-period" name="period" data-print-period>
                            @foreach (\App\Support\PrintPeriod::CHOICES as $pk => $pl)<option value="{{ $pk }}">{{ $pl }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field" data-print-range hidden>
                        <label for="pr-from">From</label><input id="pr-from" type="date" name="from">
                        <label for="pr-to">To</label><input id="pr-to" type="date" name="to">
                    </div>
                    <div class="field">
                        <label for="pr-orient">Page</label>
                        <select id="pr-orient" name="orient"><option value="portrait">A4 portrait</option><option value="landscape">A4 landscape</option></select>
                    </div>
                    <p class="muted small" style="margin:0">The page carries the hotel name, address and phone on the left and the logo at the top right. The period uses the first date column of this list.</p>
                    <div class="inline">
                        <button class="btn btn-primary" type="submit">Print</button>
                        <button class="btn" type="submit" formaction="{{ route('records.pdf', ['register' => $key]) }}" formtarget="_self">PDF</button>
                    </div>
                </form>
            </details>
        @endif
        @if ($can['export'])
            <a class="btn" href="{{ route('records.export', ['register' => $key, 'format' => 'xlsx'] + $q) }}" data-selected-link>Excel</a>
            <a class="btn" href="{{ route('records.export', ['register' => $key, 'format' => 'csv'] + $q) }}" data-selected-link>CSV</a>
        @endif
    </div>
</div>

<form method="GET" action="{{ \App\Support\Registers::url($key) }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $f['q'] }}" placeholder="Type any word from any column" autocomplete="off">
    </div>
    <div>
        <label for="per">Rows per page</label>
        <select id="per" name="per">@foreach ([25, 50, 100] as $n)<option value="{{ $n }}" @selected($f['per'] === $n)>{{ $n }}</option>@endforeach</select>
    </div>
    @if ($can['delete'])
        <div><label class="check"><input type="checkbox" name="trash" value="1" @checked($f['trash'])> Show trash</label></div>
    @endif
    <div><button class="btn" type="submit">Search</button></div>
</form>

<form method="POST" action="{{ route('records.bulk', ['register' => $key]) }}" id="bulk-form" data-total="{{ $page->total() }}" data-confirm="{{ $needsApproval ? 'Send delete requests for the ticked rows to an approver?' : 'Delete the ticked rows? They can be restored from the trash view.' }}">
    @csrf
    <input type="hidden" name="q" value="{{ $f['q'] }}">
    @if ($can['delete'] && !$f['trash'])
        <div class="bulkbar" hidden data-bulkbar>
            <span data-bulk-count>0</span> ticked.
            <span data-all-wrap hidden>
                <label class="check"><input type="checkbox" name="all_matching" value="1" data-all-matching> Select all {{ $page->total() }} rows that match the search</label>
            </span>
            <button class="btn btn-danger btn-sm" type="submit">{{ $needsApproval ? 'Request delete' : 'Delete ticked' }}</button>
        </div>
    @endif
    <div class="table-wrap">
        <table class="list">
            <thead>
            <tr>
                @if ($can['delete'] && !$f['trash'])<th style="width:34px"><input type="checkbox" data-select-all aria-label="Select all rows on this page"></th>@endif
                @foreach ($cols as $c)
                    <th>@if ($c['sensitive'] || in_array($c['type'], ['file', 'textarea', 'lookup'], true)){{ $c['label'] }}@else<a href="{{ $sortUrl($c['name']) }}">{{ $c['label'] }}{{ $arrow($c['name']) }}</a>@endif</th>
                @endforeach
                <th class="right">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    @if ($can['delete'] && !$f['trash'])<td><input type="checkbox" name="ids[]" value="{{ $row['rec']->id }}" data-row aria-label="Select this row"></td>@endif
                    @foreach ($cols as $c)
                        <td @class(['sens' => $c['sensitive']])>@if ($loop->first)<a href="{{ route('records.show', ['register' => $key, 'id' => $row['rec']->id]) }}">{{ $row['v'][$c['name']] ?: '-' }}</a>@else{{ $row['v'][$c['name']] }}@endif</td>
                    @endforeach
                    <td class="right nowrap">
                        @if ($f['trash'])
                            <button class="btn btn-sm" type="submit" form="act-{{ $row['rec']->id }}">Restore</button>
                        @else
                            @if ($can['edit'])<a class="btn btn-sm" href="{{ route('records.edit', ['register' => $key, 'id' => $row['rec']->id]) }}">Edit</a>@endif
                            @if ($can['delete'])<button class="btn btn-sm btn-danger" type="submit" form="act-{{ $row['rec']->id }}" data-confirm="{{ $needsApproval ? 'Send a delete request to an approver?' : 'Delete this row? It can be restored from the trash view.' }}">{{ $needsApproval ? 'Request delete' : 'Delete' }}</button>@endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($cols) + 2 }}" class="muted">{{ $f['trash'] ? 'The trash is empty.' : 'Nothing here yet.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</form>
@foreach ($rows as $row)
    @if ($f['trash'])
        <form id="act-{{ $row['rec']->id }}" method="POST" action="{{ route('records.restore', ['register' => $key, 'id' => $row['rec']->id]) }}">@csrf</form>
    @else
        <form id="act-{{ $row['rec']->id }}" method="POST" action="{{ route('records.destroy', ['register' => $key, 'id' => $row['rec']->id]) }}">@csrf @method('DELETE')</form>
    @endif
@endforeach

<p class="muted small">{{ $page->total() }} {{ \Illuminate\Support\Str::plural($reg['singular'], $page->total()) }}. @if ($reg['has_sensitive'])Sensitive columns are masked unless your role may see them; every time one is shown it is written to the sensitive-access log.@endif</p>
{{ $page->links('pagination::bootstrap-4') }}
<script>
(function () {
    var f = document.querySelector('[data-printform]');
    if (!f) { return; }
    var per = f.querySelector('[data-print-period]'), rng = f.querySelector('[data-print-range]');
    function sync() { rng.hidden = per.value !== 'range'; }
    per.addEventListener('change', sync); sync();
    f.addEventListener('submit', function () {
        var ids = Array.prototype.slice.call(document.querySelectorAll('[data-row]:checked')).map(function (r) { return r.value; });
        f.querySelector('[data-print-ids]').value = ids.join(',');
    });
})();
</script>
@endsection
