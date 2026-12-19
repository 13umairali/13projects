{{-- Dahiinn P5.S2 ID-0014 LOCKED R1 --}}
@php $st = $rec->data['status'] ?? 'draft'; @endphp
<div class="card" style="margin-top:14px">
    <h3>Appraisal {{ $st }}: average {{ $rec->data['overall'] ?? '' }} ({{ $rec->data['rating'] ?? '' }})</h3>
    @if ($st === 'draft' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('hr.appraisal.do', ['id' => $rec->id, 'do' => 'submit']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Submit for approval</button></form>
    @endif
    @if ($st === 'submitted' && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('hr.appraisal.do', ['id' => $rec->id, 'do' => 'final']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit" data-confirm="Make this appraisal final?">Make it final</button></form>
        <form method="POST" action="{{ route('hr.appraisal.do', ['id' => $rec->id, 'do' => 'reopen']) }}" class="inline">@csrf<button class="btn" type="submit">Send back to draft</button></form>
    @endif
    <p class="muted">Rating: 4.5 and above excellent, 3.5 good, 2.5 satisfactory, below that poor. Only a draft can be edited.</p>
</div>
