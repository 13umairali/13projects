{{-- Dahiinn P5.S4 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Routine jobs due')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.pm_schedules.index') }}">Preventive Schedule</a></div>
        <h1>Routine jobs due</h1>
    </div>
</div>
<p class="muted">Schedules due today or in the next 7 days ({{ $today }}).</p>
<form method="POST" action="{{ route('maintenance.due.make') }}" style="margin-bottom:12px">@csrf<button class="btn btn-primary" type="submit">Make the work orders of everything due today or overdue</button></form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Schedule</th><th>Task</th><th>Due</th><th>Work order</th></tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr><td><a href="{{ route('records.show', ['register' => 'pm_schedules', 'id' => $row['schedule']->id]) }}">{{ $row['schedule']->data['number'] ?? '' }}</a></td>
                <td>{{ $row['schedule']->data['title'] ?? '' }}</td>
                <td>{{ $row['schedule']->data['next_due'] ?? '' }}@if ($row['overdue']) (overdue)@endif</td>
                <td>@if ($row['open'])<a href="{{ route('records.show', ['register' => 'work_orders', 'id' => $row['open']->id]) }}">{{ $row['open']->data['number'] ?? '' }}</a>@else none @endif</td></tr>
        @empty
            <tr><td colspan="4" class="muted">Nothing is due.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
