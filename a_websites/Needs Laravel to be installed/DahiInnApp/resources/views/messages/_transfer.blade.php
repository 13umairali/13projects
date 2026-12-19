{{-- Dahiinn P5.S7 ID-0014 LOCKED R2 --}}
@php $st = $rec->data['status'] ?? 'sent'; @endphp
<div class="card" style="margin-top:14px">
    <h3>This document is {{ $st }}</h3>
    @if ($st === 'received')<p>Received on {{ $rec->data['received_on'] ?? '' }} by {{ $rec->data['received_by'] ?? '' }}.</p>@endif
    @if ($st === 'returned')<p>Returned: {{ $rec->data['return_reason'] ?? '' }}</p>@endif
    @if ($st === 'sent' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('messages.transfer.do', ['id' => $rec->id, 'do' => 'receive']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Mark received</button></form>
        <form method="POST" action="{{ route('messages.transfer.do', ['id' => $rec->id, 'do' => 'return']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Why returned (needed)" size="26" maxlength="500"><button class="btn" type="submit">Return</button></form>
    @endif
    @if ($st === 'returned' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('messages.transfer.do', ['id' => $rec->id, 'do' => 'resend']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Send again</button></form>
    @endif
    <p class="muted">This tracks the document; no file is attached.</p>
</div>
