{{-- Dahiinn P5.S1 ID-0015 LOCKED R1 --}}
@php $st = $rec->data['status'] ?? 'draft'; @endphp
<div class="card" style="margin-top:14px">
    <h3>Contract {{ $st }}@if ($st === 'ended') on {{ $rec->data['ended_on'] ?? '' }}@endif</h3>
    <p><a class="btn" href="{{ route('hr.contract.print', ['id' => $rec->id]) }}" target="_blank" rel="noopener">Print the contract</a></p>
    @if ($can['approve'] ?? false)
        @if ($st === 'draft')<form method="POST" action="{{ route('hr.contract.activate', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Activate the contract</button></form>@endif
        @if ($st === 'active')
            <form method="POST" action="{{ route('hr.contract.end', ['id' => $rec->id]) }}" class="inline">@csrf<input type="date" name="date" aria-label="End date"><button class="btn btn-danger" type="submit" data-confirm="End this contract?">End the contract</button></form>
            <p class="muted">Leave the date empty to end it today.</p>
        @endif
    @endif
    <p class="muted">Activating a contract sets the basic salary on the staff register. A staff member can have only one active contract.</p>
</div>
