{{-- Dahiinn P3.S1 ID-0009 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Room status board')

@section('content')
@php $labels = ['clean' => 'Clean', 'dirty' => 'Dirty', 'inspected' => 'Inspected', 'out_of_order' => 'Out of order', 'out_of_service' => 'Out of service']; @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'housekeeping']) }}">Housekeeping &amp; Laundry</a></div>
        <h1>Room status board</h1>
    </div>
    <div class="inline">
        <a class="btn" href="{{ \App\Support\Registers::url('hk_tasks') }}">Tasks</a>
        <a class="btn" href="{{ \App\Support\Registers::url('inspections') }}">Inspections</a>
        @if ($canAdd)<form method="POST" action="{{ route('housekeeping.tasks.generate') }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Make cleaning tasks for dirty rooms</button></form>@endif
    </div>
</div>
<div class="card" style="margin-bottom:14px">
    <p>
        <a href="{{ route('housekeeping.board') }}">All</a>
        @foreach ($labels as $k => $v) | <a href="{{ route('housekeeping.board', ['status' => $k]) }}">{{ $v }}: {{ $counts[$k] ?? 0 }}</a>@endforeach
    </p>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Room</th><th>Floor</th><th>Type</th><th>Status</th><th>Guest</th><th>Task</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'rooms', 'id' => $r['id']]) }}">{{ $r['number'] }}</a></td>
                <td>{{ $r['floor'] ?: '-' }}</td><td>{{ $r['type'] }}</td>
                <td>{{ $labels[$r['status']] ?? $r['status'] }}@if ($r['note'])<div class="muted">{{ $r['note'] }}</div>@endif</td>
                <td>@if ($r['occupied']){{ $r['guest'] }} <span class="muted">until {{ $r['out'] }}</span>@else - @endif</td>
                <td>{{ $r['task'] ? 'Open' : '-' }}</td>
                <td class="right">
                    @if ($canEdit && $r['targets'])
                    <form method="POST" action="{{ route('housekeeping.status', ['id' => $r['id']]) }}" class="inline">
                        @csrf
                        <select name="to" aria-label="Change status of room {{ $r['number'] }}">@foreach ($r['targets'] as $t)<option value="{{ $t }}">{{ $labels[$t] }}</option>@endforeach</select>
                        <input type="text" name="note" placeholder="Reason (out of order)" maxlength="190" aria-label="Reason">
                        <button class="btn" type="submit">Change</button>
                    </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No rooms. Add rooms in Rooms &amp; Rates first.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">A room that is out of order or out of service is not sold. It comes back as dirty. A dirty room becomes clean when its cleaning task is finished or here; "inspected" is a supervisor's step (or an Inspection that passes).</p>
@endsection
