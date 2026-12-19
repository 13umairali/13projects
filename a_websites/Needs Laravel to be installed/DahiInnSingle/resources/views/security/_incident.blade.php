{{-- Dahiinn P5.S5 ID-0011 LOCKED R1 --}}
@php $st = $rec->data['status'] ?? 'open'; @endphp
<div class="card" style="margin-top:14px">
    <h3>This incident is {{ $st }}</h3>
    @if (!empty($rec->data['police_informed']))<p>Police informed, report {{ $rec->data['police_ref'] ?? '' }}.</p>@endif
    @if ($st === 'closed')<p>Closed on {{ $rec->data['closed_on'] ?? '' }}: {{ $rec->data['outcome'] ?? '' }}</p>@endif
    @if ($st === 'open' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('security.act', ['register' => 'incidents', 'id' => $rec->id, 'do' => 'investigate']) }}" class="inline">@csrf<button class="btn" type="submit">Start the investigation</button></form>
    @endif
    @if ($st !== 'closed' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('security.act', ['register' => 'incidents', 'id' => $rec->id, 'do' => 'close']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Outcome (needed)" size="34" maxlength="500"><button class="btn btn-primary" type="submit">Close the incident</button></form>
    @endif
    <p class="muted">Only an open incident can be edited. Closing needs the outcome.</p>
</div>
