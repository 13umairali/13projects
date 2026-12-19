{{-- Dahiinn P5.S2 ID-0013 LOCKED R1 --}}
@php
    $svc = app(\App\Services\HrPeopleService::class);
    $st = $rec->data['status'] ?? 'planned';
    $people = $svc->participantsOf($rec);
@endphp
<div class="card" style="margin-top:14px">
    <h3>This training is {{ $st }}</h3>
    @if ($st === 'planned' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('hr.training.do', ['id' => $rec->id, 'do' => 'finish']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Mark as done</button></form>
        <form method="POST" action="{{ route('hr.training.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel this training?">Cancel the training</button></form>
        <a class="btn" href="{{ url('/r/training_records/new') }}">Enrol a person</a>
    @endif
    <h4>Participants ({{ count($people) }})</h4>
    @forelse ($people as $p)
        <div><a href="{{ route('records.show', ['register' => 'training_records', 'id' => $p->id]) }}">{{ $p->data['name'] ?? '' }}</a> - {{ $p->data['result'] ?? '' }}@if (($p->data['score'] ?? '') !== '') (score {{ $p->data['score'] }})@endif</div>
    @empty
        <p class="muted">Nobody is enrolled yet.</p>
    @endforelse
    @if ($st === 'done')<p class="muted">After the training is done, open each participant and choose completed, absent or failed.</p>@endif
</div>
