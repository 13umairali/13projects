{{-- Dahiinn P5.S6 ID-0012 LOCKED R1 --}}
@php $st = $rec->data['status'] ?? 'draft'; @endphp
<div class="card" style="margin-top:14px">
    <h3>This post is {{ $st }}</h3>
    @if ($st === 'posted')<p>Marked as posted on {{ $rec->data['posted_on'] ?? '' }}.</p>@endif
    @if ($st === 'cancelled')<p>Cancelled: {{ $rec->data['cancel_reason'] ?? '' }}</p>@endif
    @if ($st === 'draft' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('marketing.post.do', ['id' => $rec->id, 'do' => 'schedule']) }}" class="inline">@csrf<button class="btn" type="submit">Schedule</button></form>
    @endif
    @if (in_array($st, ['draft', 'scheduled'], true) && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('marketing.post.do', ['id' => $rec->id, 'do' => 'posted']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Mark as posted</button></form>
        <form method="POST" action="{{ route('marketing.post.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Reason (needed)" size="24" maxlength="500"><button class="btn btn-danger" type="submit">Cancel</button></form>
    @endif
    <p class="muted">The program does not publish to the social networks yet: post by hand, then press "Mark as posted".</p>
</div>
