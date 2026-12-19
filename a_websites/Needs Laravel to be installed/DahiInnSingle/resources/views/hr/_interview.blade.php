{{-- Dahiinn P5.S1 ID-0011 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'scheduled';
    $app = !empty($rec->data['application']) ? \App\Models\Record::query()->where('register', 'applications')->find($rec->data['application']) : null;
@endphp
<div class="card" style="margin-top:14px">
    <h3>Interview {{ $st }}@if ($st === 'done'), result {{ $rec->data['result'] ?? '' }}@if (($rec->data['score'] ?? '') !== '') ({{ $rec->data['score'] }}/10)@endif @endif</h3>
    @if ($app)<p>Candidate: <a href="{{ route('records.show', ['register' => 'applications', 'id' => $app->id]) }}">{{ $app->title }}</a></p>@endif
    @if (($can['edit'] ?? false) && $st === 'scheduled')
        <form method="POST" action="{{ route('hr.interview.close', ['id' => $rec->id]) }}" class="inline">@csrf
            <select name="to" aria-label="Outcome"><option value="done">Interview done</option><option value="no_show">Candidate did not come</option><option value="cancelled">Cancel the interview</option></select>
            <select name="result" aria-label="Result"><option value="">Result</option><option value="pass">Pass</option><option value="hold">Hold</option><option value="fail">Fail</option></select>
            <input type="text" name="score" placeholder="Score 1-10" size="8" maxlength="2">
            <input type="text" name="notes" placeholder="Notes" size="30" maxlength="1000">
            <button class="btn" type="submit">Save</button></form>
        <p class="muted">A result is needed when the interview is done, and it cannot be marked done before its date.</p>
    @endif
</div>
