{{-- Dahiinn P11.S5 ID-0056 LOCKED R1 --}}
{{-- Dahiinn P11.S5 ID-0053 LOCKED R1: HR - the attendance day with selfies, place and exceptions --}}
@extends('layouts.app')

@section('title', 'Selfie attendance')

@section('content')
<style>
    .att-count { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0 14px; }
    .att-count span { border: 1px solid var(--line); border-radius: 10px; padding: 6px 12px; background: var(--card); }
    .att-table { width: 100%; border-collapse: collapse; }
    .att-table th, .att-table td { text-align: start; padding: 8px 6px; border-bottom: 1px solid var(--line); vertical-align: top; }
    .att-table img { width: 56px; height: 56px; object-fit: cover; border-radius: 8px; border: 1px solid var(--line); display: block; }
    .att-pun { display: flex; gap: 8px; align-items: flex-start; }
    .att-chip { display: inline-block; padding: 2px 9px; border-radius: 999px; border: 1px solid var(--line); font-size: 13px; }
    .att-present { background: #e7f7ee; border-color: #8fd3ac; }
    .att-late { background: #fff4de; border-color: #f0c674; }
    .att-absent { background: #fde8e8; border-color: #f0a3a3; }
    .att-leave, .att-off { background: #eaf0fb; border-color: #a9bde6; }
    .att-flag { color: #b42318; font-size: 13px; }
    .att-wrap { overflow-x: auto; }
</style>
<div class="narrow-wide">
    <div class="head">
        <h1>Selfie attendance</h1>
    </div>

    <div class="card" style="margin-bottom:14px">
        <p style="margin:0">Staff check in and out with the Dahiinn Attendance app, by selfie, inside the hotel's circle. Every time and place is taken from this server, never from the phone's clock.</p>
        <p style="margin:8px 0 0">
            <a class="btn" href="{{ route('attendance.setup') }}">Setup, phones and the app</a>
            <a class="btn" href="{{ route('hr.attendance.month') }}">Monthly attendance</a>
            <a class="btn" href="{{ route('reg.rosters.index') }}">Rosters</a>
            <a class="btn" href="{{ route('reg.leaves.index') }}">Leave</a>
        </p>
    </div>

    @if (!$prop || !$p)
        <div class="card"><p style="margin:0">Choose one property in the top bar to see its attendance.</p></div>
    @else
        <form method="get" action="{{ route('attendance.live') }}" class="card" style="margin-bottom:14px">
            <label class="field" style="display:inline-block">Day
                <input type="date" name="date" value="{{ $date }}" max="{{ $data['today'] }}">
            </label>
            <button class="btn" type="submit">Show</button>
            <a class="btn" href="{{ route('attendance.live', ['date' => date('Y-m-d', strtotime($date . ' -1 day'))]) }}">Previous day</a>
            @if ($date < $data['today'])<a class="btn" href="{{ route('attendance.live', ['date' => date('Y-m-d', strtotime($date . ' +1 day'))]) }}">Next day</a>@endif
        </form>

        @php $c = $data['count']; @endphp
        <div class="att-count">
            <span><strong>{{ $c['present'] ?? 0 }}</strong> present</span>
            <span><strong>{{ $c['late'] ?? 0 }}</strong> late</span>
            <span><strong>{{ $c['absent'] ?? 0 }}</strong> absent</span>
            <span><strong>{{ $c['leave'] ?? 0 }}</strong> on leave</span>
            <span><strong>{{ $c['off'] ?? 0 }}</strong> day off</span>
            @if ($date >= $data['today'])<span><strong>{{ $c['waiting'] ?? 0 }}</strong> not in yet</span>@endif
            <span><strong>{{ $c['flags'] }}</strong> to look at</span>
        </div>

        @if ($mayManage && $date < $data['today'])
            <form method="post" action="{{ route('attendance.close') }}" style="margin-bottom:12px">
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">
                <button class="btn" type="submit">Close this day (record absent, leave and day off)</button>
                <span class="muted">People with nothing recorded are written as absent, leave or day off, so Payroll counts them.</span>
            </form>
        @endif

        <div class="card att-wrap">
            <table class="att-table">
                <thead><tr><th>Person</th><th>Shift</th><th>Status</th><th>Check in</th><th>Check out</th><th>Notes</th></tr></thead>
                <tbody>
                @forelse ($data['rows'] as $r)
                    @php
                        $labels = ['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'leave' => 'On leave', 'off' => 'Day off', 'waiting' => 'Not in yet'];
                        $rec = $r['record'];
                    @endphp
                    <tr>
                        <td><strong>{{ $r['name'] }}</strong><br><span class="muted">{{ $r['code'] }}</span></td>
                        <td>{{ $r['plan']['label'] }}</td>
                        <td><span class="att-chip att-{{ $r['state'] }}">{{ $labels[$r['state']] ?? $r['state'] }}</span>@if ($r['derived'] && $r['state'] === 'absent')<br><span class="muted">not closed yet</span>@endif</td>
                        <td>
                            @if ($rec && ($rec->data['check_in'] ?? '') !== '')
                                <div class="att-pun">
                                    @if ($r['in'] && $r['in']->selfie_path)<a href="{{ route('attendance.selfie', ['id' => $r['in']->id, 'full' => 1]) }}" target="_blank" rel="noopener"><img loading="lazy" alt="Check-in selfie of {{ $r['name'] }}" src="{{ route('attendance.selfie', ['id' => $r['in']->id]) }}"></a>@endif
                                    <div>{{ $rec->data['check_in'] }}@if ($r['in'])<br><span class="muted">{{ $r['in']->distance_m }} m from the hotel</span>@else<br><span class="muted">typed by HR</span>@endif</div>
                                </div>
                            @else - @endif
                        </td>
                        <td>
                            @if ($rec && ($rec->data['check_out'] ?? '') !== '')
                                <div class="att-pun">
                                    @if ($r['out'] && $r['out']->selfie_path)<a href="{{ route('attendance.selfie', ['id' => $r['out']->id, 'full' => 1]) }}" target="_blank" rel="noopener"><img loading="lazy" alt="Check-out selfie of {{ $r['name'] }}" src="{{ route('attendance.selfie', ['id' => $r['out']->id]) }}"></a>@endif
                                    <div>{{ $rec->data['check_out'] }}@if ($r['out'])<br><span class="muted">{{ $r['out']->distance_m }} m from the hotel</span>@endif<br><span class="muted">{{ intdiv((int) ($rec->data['minutes'] ?? 0), 60) }} h {{ ((int) ($rec->data['minutes'] ?? 0)) % 60 }} min</span></div>
                                </div>
                            @else - @endif
                        </td>
                        <td>
                            @foreach ($r['flags'] as $f)<div class="att-flag">{{ ['repeat-selfie' => 'The same photo was used before.', 'no-check-out' => 'No check-out was recorded.', 'typed-by-hr' => 'Times typed by HR, no selfie.', 'mock' => 'Fake location.'][$f] ?? $f }}</div>@endforeach
                            @if ($r['rejected'])<div class="muted">{{ $r['rejected'] }} refused try(ies). Last: {{ $r['last_reject']->reason }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">There are no active staff in this property.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($mayManage)
            <div class="card" style="margin-top:14px">
                <h2 style="margin-top:0">Correct a record</h2>
                <p class="muted">For a forgotten phone or a failed selfie. A reason is required and the old values go to the audit log.</p>
                <form method="post" action="{{ route('attendance.correct') }}">
                    @csrf
                    <label class="field">Person
                        <select name="staff" required>
                            @foreach ($staff as $s)@if ((string) $s->property_id === $prop)<option value="{{ $s->id }}" @selected(old('staff') === (string) $s->id)>{{ $s->data['name'] ?? '' }} ({{ $s->data['code'] ?? '' }})</option>@endif @endforeach
                        </select>
                    </label>
                    <label class="field">Day <input type="date" name="date" value="{{ old('date', $date) }}" max="{{ $data['today'] }}" required></label>
                    <label class="field">Status
                        <select name="status">
                            @foreach (['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'leave' => 'On leave', 'off' => 'Day off'] as $k => $v)<option value="{{ $k }}" @selected(old('status', 'present') === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </label>
                    <label class="field">Check in (like 09:00) <input type="text" name="check_in" value="{{ old('check_in') }}" maxlength="5"></label>
                    <label class="field">Check out (like 17:30) <input type="text" name="check_out" value="{{ old('check_out') }}" maxlength="5"></label>
                    <label class="field">Reason <input type="text" name="reason" value="{{ old('reason') }}" maxlength="200" required></label>
                    <button class="btn" type="submit">Save the correction</button>
                </form>
            </div>
        @endif
    @endif
</div>
@endsection
