{{-- Dahiinn P5.S1 ID-0013 LOCKED R1 --}}
<div class="card" style="margin-top:14px">
    <h3>Letter {{ $rec->data['status'] ?? '' }}</h3>
    <p><a class="btn btn-primary" href="{{ route('hr.letter.print', ['id' => $rec->id]) }}" target="_blank" rel="noopener">Print the letter</a></p>
    @if (($can['approve'] ?? false) && ($rec->data['status'] ?? '') === 'issued')
        <form method="POST" action="{{ route('hr.letter.cancel', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Cancel this letter? A new one can be made from the offer.">Cancel the letter</button></form>
    @endif
    <p class="muted">Cancelling a letter keeps it on record, marked as cancelled; the offer can then get a new letter.</p>
</div>
