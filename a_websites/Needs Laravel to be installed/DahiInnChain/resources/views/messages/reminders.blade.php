{{-- Dahiinn P5.S7 ID-0011 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Due reminders')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.team_reminders.index') }}">Reminders</a></div>
        <h1>Due reminders</h1>
    </div>
</div>
<p class="muted">Open reminders for today or earlier. Reminders are shared with the team; the person who made it is shown.</p>
<form method="POST" action="{{ route('messages.reminders.notify') }}" style="margin-bottom:12px">@csrf<button class="btn" type="submit">Send me a bell message for my due reminders</button></form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Reminder</th><th>Due</th><th>Made by</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $row)
            @php $r = $row['reminder']; @endphp
            <tr><td><a href="{{ route('records.show', ['register' => 'team_reminders', 'id' => $r->id]) }}">{{ $r->title }}</a></td>
                <td>{{ $r->data['due_date'] ?? '' }}@if ($row['overdue']) (overdue)@endif</td>
                <td>{{ $r->data['owner_name'] ?? '' }}</td>
                <td>
                    <form method="POST" action="{{ route('messages.reminder.do', ['id' => $r->id, 'do' => 'done']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Done</button></form>
                    <form method="POST" action="{{ route('messages.reminder.do', ['id' => $r->id, 'do' => 'snooze']) }}" class="inline">@csrf<button class="btn" type="submit">Tomorrow</button></form>
                    <form method="POST" action="{{ route('messages.reminder.do', ['id' => $r->id, 'do' => 'cancel']) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Cancel</button></form>
                </td></tr>
        @empty
            <tr><td colspan="4" class="muted">Nothing is due.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">Nothing runs by itself: a reminder appears here when its day comes. "Done" on a repeating reminder moves it to its next day.</p>
@endsection
