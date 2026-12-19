{{-- Dahiinn P1.S4 ID-0028 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Import ' . $reg['label'])

@section('content')
@php $key = $reg['key']; @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ \App\Support\Registers::url($key) }}">{{ $reg['label'] }}</a></div>
        <h1>Import {{ strtolower($reg['label']) }}</h1>
    </div>
</div>
<div class="card">
    <ol>
        <li><a class="btn btn-sm" href="{{ route('records.import.template', ['register' => $key]) }}">Download the template</a> (a CSV file with the right column headings; it opens in Excel).</li>
        <li>Fill one row per {{ $reg['singular'] }}. At most {{ \App\Services\RecordService::MAX_IMPORT_ROWS }} rows and 5 MB per file.</li>
        <li>Upload it below. Every row is checked like the normal form: good rows are saved, bad rows are listed with the reason, and nothing is lost.</li>
    </ol>
    <form method="POST" action="{{ route('records.import.store', ['register' => $key]) }}" enctype="multipart/form-data" class="toolbar">
        @csrf
        <div class="grow"><label for="file">CSV or Excel file</label><input type="file" id="file" name="file" accept=".csv,.txt,.xlsx,.xls" required></div>
        <div><button class="btn btn-primary" type="submit">Import</button></div>
    </form>
</div>
@if ($result)
    <div class="card">
        <h2>Result</h2>
        <p><strong>{{ $result['created'] }}</strong> of {{ $result['total'] }} rows were saved. <strong>{{ count($result['errors']) }}</strong> rows were not saved.</p>
        @if ($result['errors'])
            <div class="table-wrap"><table class="list"><thead><tr><th>Line in the file</th><th>Why it was not saved</th></tr></thead><tbody>
            @foreach (array_slice($result['errors'], 0, 200) as $e)<tr><td>{{ $e['line'] }}</td><td>{{ $e['message'] }}</td></tr>@endforeach
            </tbody></table></div>
            @if (count($result['errors']) > 200)<p class="muted">Only the first 200 problems are shown.</p>@endif
            <p class="muted">Correct those rows in your file and upload only them again.</p>
        @endif
    </div>
@endif
@endsection
