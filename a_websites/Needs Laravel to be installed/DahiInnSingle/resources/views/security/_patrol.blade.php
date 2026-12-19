{{-- Dahiinn P5.S5 ID-0012 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'planned';
    $cps = app(\App\Services\SecurityService::class)->checkpointsOf($rec);
@endphp
<div class="card" style="margin-top:14px">
    <h3>This patrol is {{ str_replace('_', ' ', $st) }}</h3>
    @foreach ($cps as $i => $c)
        <div>
            {{ $c['done'] ? '[done]' : '[ ]' }} {{ $c['name'] }}
            @if ($st === 'in_progress' && !$c['done'] && ($can['edit'] ?? false))
                <form method="POST" action="{{ route('security.act', ['register' => 'patrols', 'id' => $rec->id, 'do' => 'tick']) }}" class="inline">@csrf<input type="hidden" name="index" value="{{ $i }}"><button class="btn" type="submit">Tick</button></form>
            @endif
        </div>
    @endforeach
    @if ($st === 'completed' && !empty($rec->data['missed_note']))<p>Missed because: {{ $rec->data['missed_note'] }}</p>@endif
    @if ($st === 'planned' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('security.act', ['register' => 'patrols', 'id' => $rec->id, 'do' => 'start']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Start the patrol</button></form>
    @endif
    @if ($st === 'in_progress' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('security.act', ['register' => 'patrols', 'id' => $rec->id, 'do' => 'complete']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Why some were missed (if any)" size="30" maxlength="500"><button class="btn btn-primary" type="submit">Complete the patrol</button></form>
    @endif
</div>
