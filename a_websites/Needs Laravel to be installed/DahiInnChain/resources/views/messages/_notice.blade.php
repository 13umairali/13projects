{{-- Dahiinn P5.S7 ID-0013 LOCKED R2 --}}
@php
    $st = $rec->data['status'] ?? 'draft';
    $count = count(app(\App\Services\MessagesService::class)->noticeAudience($rec));
@endphp
<div class="card" style="margin-top:14px">
    @if ($st === 'sent')
        <h3>Sent on {{ $rec->data['sent_on'] ?? '' }} to {{ $rec->data['recipients'] ?? 0 }} person(s)</h3>
        <p class="muted">Sent by {{ $rec->data['sent_by'] ?? '' }}. They see it under the bell. A sent notice cannot be changed.</p>
    @else
        <h3>This notice is a draft</h3>
        <p>It would reach {{ $count }} person(s) now.</p>
        @if ($can['edit'] ?? false)
            <form method="POST" action="{{ route('messages.notice.send', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Send the notice</button></form>
        @endif
    @endif
</div>
