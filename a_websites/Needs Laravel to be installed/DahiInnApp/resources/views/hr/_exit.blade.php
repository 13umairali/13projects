{{-- Dahiinn P5.S2 ID-0016 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'pending';
    $cur = app(\App\Services\RecordService::class)->currency();
@endphp
<div class="card" style="margin-top:14px">
    <h3>This exit is {{ $st }}</h3>
    @if ($st === 'completed')<p>Completed on {{ $rec->data['completed_on'] ?? '' }}. Pay for the last month: {{ \App\Support\Money::format((int) ($rec->data['final_pay'] ?? 0), $cur) }}.</p>@endif
    @if ($st === 'pending' && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('hr.exit.do', ['id' => $rec->id, 'do' => 'approve']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Approve the exit</button></form>
    @endif
    @if ($st === 'approved' && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('hr.exit.do', ['id' => $rec->id, 'do' => 'complete']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit" data-confirm="Complete the exit? The person is marked as left and the active contract ends.">Complete the exit</button></form>
    @endif
    @if (in_array($st, ['pending', 'approved'], true) && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('hr.exit.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel this exit?">Cancel the exit</button></form>
    @endif
    <p class="muted">Before the exit can be completed, tick the three clearance boxes (edit the exit) and wait for the last working day. Completing it marks the person as left and ends the active contract.</p>
</div>
