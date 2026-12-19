{{-- Dahiinn P7.S3 ID-0009 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Do an inspection')

@section('content')
<h1>Do an inspection</h1>
<p class="muted">Choose a checklist, tick every line that is in order, and save. The score is the ticked lines divided by all lines, in percent.</p>
<form method="GET" action="{{ route('standards.inspect') }}" class="card" style="margin-bottom:14px">
    <label for="checklist">Checklist</label>
    <select id="checklist" name="checklist" onchange="this.form.submit()">
        <option value="">Choose...</option>
        @foreach ($lists as $l)<option value="{{ $l->id }}" {{ $list && (string) $list->id === (string) $l->id ? 'selected' : '' }}>{{ $l->data['name'] }}</option>@endforeach
    </select>
    <div class="savebar"><button class="btn" type="submit">Open</button></div>
</form>
@if ($list)
<form method="POST" action="{{ route('standards.inspect.save') }}" class="card">@csrf
    <input type="hidden" name="checklist" value="{{ $list->id }}">
    <div class="grid">
        <div><label for="area">Place inspected</label><input id="area" name="area" value="{{ old('area') }}" required maxlength="80"></div>
        <div><label for="day">Day</label><input id="day" type="date" name="day" value="{{ old('day', $day) }}" required></div>
    </div>
    <h3>{{ $list->data['name'] }}</h3>
    @foreach ($items as $i => $line)
        <div><label><input type="checkbox" name="ok[]" value="{{ $i }}"> {{ $line }}</label></div>
    @endforeach
    <label for="notes" style="margin-top:10px">Notes</label><textarea id="notes" name="notes" maxlength="500">{{ old('notes') }}</textarea>
    <div class="savebar"><button class="btn btn-primary" type="submit">Save the inspection</button></div>
</form>
@endif
@endsection
