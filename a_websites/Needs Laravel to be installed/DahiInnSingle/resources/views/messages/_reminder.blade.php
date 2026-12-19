{{-- Dahiinn P5.S7 ID-0015 LOCKED R2 --}}
@php $st = $rec->data['status'] ?? 'open'; @endphp
<div class="card" style="margin-top:14px">
    <h3>This reminder is {{ $st }}</h3>
    @if (!empty($rec->data['last_done']))<p>Last done on {{ $rec->data['last_done'] }}.</p>@endif
    @if ($st === 'open' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('messages.reminder.do', ['id' => $rec->id, 'do' => 'done']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Done</button></form>
        <form method="POST" action="{{ route('messages.reminder.do', ['id' => $rec->id, 'do' => 'snooze']) }}" class="inline">@csrf<button class="btn" type="submit">Move to tomorrow</button></form>
        <form method="POST" action="{{ route('messages.reminder.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Cancel</button></form>
    @endif
</div>
