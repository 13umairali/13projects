{{-- Dahiinn P5.S2 ID-0015 LOCKED R1 --}}
@php
    $svc = app(\App\Services\HrPeopleService::class);
    $st = $rec->data['status'] ?? 'open';
    $others = $svc->casesOf($rec);
@endphp
<div class="card" style="margin-top:14px">
    <h3>This case is {{ $st }}</h3>
    @if (!empty($rec->data['outcome']))<p>Outcome: {{ $rec->data['outcome'] }}</p>@endif
    @if ($st === 'open' && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('hr.discipline.do', ['id' => $rec->id, 'do' => 'close']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Outcome" size="30" maxlength="500"><button class="btn btn-primary" type="submit">Close the case</button></form>
        <form method="POST" action="{{ route('hr.discipline.do', ['id' => $rec->id, 'do' => 'withdraw']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Why it is withdrawn" size="30" maxlength="500"><button class="btn" type="submit">Withdraw</button></form>
    @endif
    <h4>Other cases of this person ({{ count($others) }})</h4>
    @forelse ($others as $o)
        <div><a href="{{ route('records.show', ['register' => 'disciplinary', 'id' => $o->id]) }}">{{ $o->data['number'] ?? '' }}</a> - {{ str_replace('_', ' ', (string) ($o->data['kind'] ?? '')) }}, {{ $o->data['date'] ?? '' }} - {{ $o->data['status'] ?? '' }}</div>
    @empty
        <p class="muted">None.</p>
    @endforelse
    <p class="muted">A final warning needs an earlier written warning. Only HR managers close or withdraw a case.</p>
</div>
