{{-- Dahiinn P5.S7 ID-0012 LOCKED R2 --}}
@php $f = $rec->data['follow_up'] ?? 'none'; @endphp
<div class="card" style="margin-top:14px">
    @if ($f === 'needed')
        <h3>A follow-up is needed</h3>
        @if ($can['edit'] ?? false)
            <form method="POST" action="{{ route('messages.call.done', ['id' => $rec->id]) }}" class="inline">@csrf<input type="text" name="note" placeholder="What was done (optional)" size="30" maxlength="500"><button class="btn btn-primary" type="submit">Follow-up done</button></form>
        @endif
    @elseif ($f === 'done')
        <h3>Follow-up done on {{ $rec->data['followed_on'] ?? '' }}</h3>
        @if (!empty($rec->data['follow_note']))<p>{{ $rec->data['follow_note'] }}</p>@endif
    @else
        <h3>No follow-up needed</h3>
    @endif
</div>
