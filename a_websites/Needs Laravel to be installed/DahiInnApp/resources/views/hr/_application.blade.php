{{-- Dahiinn P5.S1 ID-0010 LOCKED R1 --}}
@php
    $svc = app(\App\Services\HrService::class);
    $st = $rec->data['status'] ?? 'new';
    $ivs = $svc->interviewsOf($rec);
    $offers = $svc->offersOf($rec);
    $cur = app(\App\Services\RecordService::class)->currency();
    $staff = !empty($rec->data['staff']) ? \App\Models\Record::query()->where('register', 'staff_members')->find($rec->data['staff']) : null;
@endphp
<div class="card" style="margin-top:14px">
    <h3>Where this application stands: {{ $st }}</h3>
    @if ($st === 'rejected' && !empty($rec->data['reject_reason']))<p>Reason: {{ $rec->data['reject_reason'] }}</p>@endif
    @if (($can['edit'] ?? false) && in_array($st, ['new', 'shortlisted', 'interviewing'], true))
        <form method="POST" action="{{ route('hr.application.move', ['id' => $rec->id]) }}" class="inline">@csrf
            <select name="to" aria-label="Move to">
                @if ($st === 'new')<option value="shortlisted">Shortlist</option>@endif
                @if ($st === 'shortlisted')<option value="interviewing">Mark as interviewing</option>@endif
                @if ($st === 'interviewing')<option value="shortlisted">Back to shortlisted</option>@endif
                <option value="rejected">Reject</option><option value="withdrawn">Candidate withdrew</option>
            </select>
            <input type="text" name="reason" placeholder="Reason (needed to reject)" size="28" maxlength="500">
            <button class="btn" type="submit">Save</button></form>
    @elseif ($st === 'offered')
        <p class="muted">There is an offer for this candidate. Withdraw it from the offer page to change the application.</p>
    @endif
    @if ($st === 'hired')
        @if ($staff)
            <p>On the staff register as <a href="{{ route('records.show', ['register' => 'staff_members', 'id' => $staff->id]) }}">{{ $staff->title }}</a>.</p>
        @elseif ($can['add'] ?? false)
            <form method="POST" action="{{ route('hr.application.staff', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Add to staff register</button></form>
        @endif
    @endif
    <h4>Interviews</h4>
    @forelse ($ivs as $i)
        <div><a href="{{ route('records.show', ['register' => 'interviews', 'id' => $i->id]) }}">{{ $i->data['number'] ?? '' }}</a> - {{ $i->data['date'] ?? '' }} {{ $i->data['time'] ?? '' }}, {{ $i->data['kind'] ?? '' }}, {{ $i->data['status'] ?? '' }}@if (($i->data['status'] ?? '') === 'done') - result {{ $i->data['result'] ?? '' }}@if (($i->data['score'] ?? '') !== '') ({{ $i->data['score'] }}/10)@endif @endif</div>
    @empty
        <p class="muted">No interview yet. Add one under Interviews.</p>
    @endforelse
    <h4>Offers</h4>
    @forelse ($offers as $o)
        <div><a href="{{ route('records.show', ['register' => 'offers', 'id' => $o->id]) }}">{{ $o->title }}</a> - {{ \App\Support\Money::format((int) ($o->data['salary'] ?? 0), $cur) }} - {{ $o->data['status'] ?? '' }}</div>
    @empty
        <p class="muted">No offer yet. Add one under Offers once the candidate is shortlisted.</p>
    @endforelse
</div>
