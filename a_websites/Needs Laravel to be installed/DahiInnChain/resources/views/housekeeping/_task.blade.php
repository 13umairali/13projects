{{-- Dahiinn P3.S1 ID-0011 LOCKED R3 --}}
@php $ts = $rec->data['status'] ?? 'open'; @endphp
@if ($can['edit'] ?? false)
<div class="card" style="margin-top:14px">
    <h3>Status: {{ ucfirst(str_replace('_', ' ', $ts)) }}</h3>
    @if (in_array($ts, ['open', 'in_progress'], true))
        @if ($ts === 'open')<form method="POST" action="{{ route('housekeeping.task.start', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn" type="submit">Start</button></form>@endif
        <form method="POST" action="{{ route('housekeeping.task.done', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Finished</button></form>
        <form method="POST" action="{{ route('housekeeping.task.cancel', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel this task?">Cancel</button></form>
        <p class="muted">Finishing a cleaning task makes a dirty room clean.</p>
    @else
        <p class="muted">This task is {{ str_replace('_', ' ', $ts) }}.</p>
    @endif
</div>
@endif
