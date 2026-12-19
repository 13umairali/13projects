{{-- Dahiinn P5.S5 ID-0010 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'expected';
    $label = ['expected' => 'expected', 'in' => 'inside', 'out' => 'gone', 'refused' => 'refused'][$st] ?? $st;
    $res = !empty($rec->data['reservation']) ? \App\Models\Record::query()->where('register', 'reservations')->find($rec->data['reservation']) : null;
@endphp
<div class="card" style="margin-top:14px">
    <h3>This visitor is {{ $label }}</h3>
    @if ($res)<p>Visiting {{ $res->data['guest_name'] ?? '' }} (reservation {{ $res->data['number'] ?? '' }}, {{ str_replace('_', ' ', (string) ($res->data['status'] ?? '')) }}).</p>@endif
    @if (!empty($rec->data['time_in']))<p>Came in at {{ $rec->data['time_in'] }} on {{ $rec->data['on_day'] ?? '' }}@if (!empty($rec->data['time_out'])), left at {{ $rec->data['time_out'] }}@endif.</p>@endif
    @if ($st === 'refused')<p>Refused: {{ $rec->data['refused_reason'] ?? '' }}</p>@endif
    @if ($st === 'expected' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('security.act', ['register' => 'visitors', 'id' => $rec->id, 'do' => 'in']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Check in</button></form>
        <form method="POST" action="{{ route('security.act', ['register' => 'visitors', 'id' => $rec->id, 'do' => 'refuse']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Reason (needed)" size="24" maxlength="500"><button class="btn btn-danger" type="submit">Refuse</button></form>
    @endif
    @if ($st === 'in' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('security.act', ['register' => 'visitors', 'id' => $rec->id, 'do' => 'out']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Check out</button></form>
    @endif
    <p class="muted">A visitor who comes to see a guest can only be checked in while that guest is checked in. Only a visitor who has not arrived can be edited.</p>
</div>
