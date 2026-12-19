{{-- Dahiinn P8.S14 ID-0007 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'One CSV for all properties')

@section('content')
<div class="narrow-wide">
    <h1>One CSV for all properties</h1>
    <p class="muted">Take one file for several properties at once, or load one file that fills several properties. The first column is always <strong>Property</strong>. You only see and change the properties your role allows. Encrypted fields (ID numbers, bank numbers and similar) are never in these files.</p>

    @if ($result)
        <div class="card">
            <h2>Import finished: {{ $result['register'] }}</h2>
            <p><strong>{{ $result['created'] }}</strong> line(s) saved.</p>
            @if (!empty($result['per']))
                <ul>@foreach ($result['per'] as $pn => $n)<li>{{ $pn }}: {{ $n }}</li>@endforeach</ul>
            @endif
            @if (!empty($result['errors']))
                <p><strong>{{ count($result['errors']) + $result['more'] }}</strong> line(s) were not saved:</p>
                <ul>@foreach ($result['errors'] as $e)<li>Line {{ $e['line'] }}: {{ $e['message'] }}</li>@endforeach</ul>
                @if ($result['more'] > 0)<p class="muted">...and {{ $result['more'] }} more.</p>@endif
            @endif
        </div>
    @endif

    <form method="GET" action="{{ route('chaincsv.export') }}" class="card">
        <h2>1. Export</h2>
        <div class="field">
            <label for="xr">List</label>
            <select id="xr" name="register">
                @foreach ($exportable as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label>Properties (tick none for all you may export)</label>
            <div>
                @foreach ($props as $pid => $pn)
                    <label style="display:inline-block;min-width:220px;margin:2px 12px 2px 0"><input type="checkbox" name="p[]" value="{{ $pid }}"> {{ $pn }}</label>
                @endforeach
            </div>
        </div>
        <button class="btn" type="submit">Download CSV</button>
    </form>

    <div class="card">
        <h2>2. Import</h2>
        <form method="GET" action="{{ route('chaincsv.template') }}">
            <div class="field">
                <label for="tr">List</label>
                <select id="tr" name="register">
                    @foreach ($importable as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
            </div>
            <button class="btn" type="submit">Download the empty file (headings only)</button>
        </form>
        <hr>
        <form method="POST" action="{{ route('chaincsv.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="ir">List</label>
                <select id="ir" name="register">
                    @foreach ($importable as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="file">CSV file (Property column holds the property name or code)</label>
                <input id="file" name="file" type="file" accept=".csv,.txt" required>
            </div>
            <button class="btn" type="submit">Import the file</button>
        </form>
        <p class="muted">Each line goes through the same checks as the normal import. Lines that fail are listed with the line number; the other lines are saved. Limit: 2000 lines per file.</p>
    </div>
</div>
@endsection
