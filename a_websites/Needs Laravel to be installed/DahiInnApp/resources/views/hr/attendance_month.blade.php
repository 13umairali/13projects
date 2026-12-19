{{-- Dahiinn P5.S2 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Monthly attendance')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.attendance.index') }}">Attendance</a></div>
        <h1>Monthly attendance {{ $data['month'] }}</h1>
    </div>
</div>
<form method="GET" action="{{ route('hr.attendance.month') }}" style="margin-bottom:12px">
    <input type="text" name="month" value="{{ $data['month'] }}" size="8" aria-label="Month like 2026-10">
    <button class="btn" type="submit">Show</button>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Staff</th><th class="right">Present</th><th class="right">Late</th><th class="right">Absent</th><th class="right">On leave</th><th class="right">Day off</th><th class="right">Hours</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $row)
            <tr><td><a href="{{ route('records.show', ['register' => 'staff_members', 'id' => $row['staff']->id]) }}">{{ $row['staff']->data['name'] ?? '' }}</a></td>
                <td class="right">{{ $row['present'] }}</td><td class="right">{{ $row['late'] }}</td><td class="right">{{ $row['absent'] }}</td><td class="right">{{ $row['leave'] }}</td><td class="right">{{ $row['off'] }}</td>
                <td class="right">{{ number_format($row['minutes'] / 60, 1) }}</td></tr>
        @empty
            <tr><td colspan="7" class="muted">No staff on the register.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">Counts of the attendance records of the month. A day with no record is not counted.</p>
@endsection
