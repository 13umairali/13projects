{{-- Dahiinn P5.S1 ID-0012 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'draft';
    $app = !empty($rec->data['application']) ? \App\Models\Record::query()->where('register', 'applications')->find($rec->data['application']) : null;
    $letter = !empty($rec->data['letter']) ? \App\Models\Record::query()->where('register', 'appointment_letters')->find($rec->data['letter']) : null;
@endphp
<div class="card" style="margin-top:14px">
    <h3>Offer {{ $st }}</h3>
    @if ($app)<p>Candidate: <a href="{{ route('records.show', ['register' => 'applications', 'id' => $app->id]) }}">{{ $app->title }}</a> ({{ $app->data['status'] ?? '' }})</p>@endif
    @if ($can['approve'] ?? false)
        @if ($st === 'draft')<form method="POST" action="{{ route('hr.offer.do', ['id' => $rec->id, 'do' => 'send']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Mark as sent to the candidate</button></form>@endif
        @if ($st === 'sent')
            <form method="POST" action="{{ route('hr.offer.do', ['id' => $rec->id, 'do' => 'accept']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Candidate accepted</button></form>
            <form method="POST" action="{{ route('hr.offer.do', ['id' => $rec->id, 'do' => 'decline']) }}" class="inline">@csrf<button class="btn" type="submit">Candidate declined</button></form>
        @endif
        @if (in_array($st, ['draft', 'sent'], true))<form method="POST" action="{{ route('hr.offer.do', ['id' => $rec->id, 'do' => 'withdraw']) }}" class="inline">@csrf<button class="btn btn-danger" type="submit" data-confirm="Withdraw this offer?">Withdraw the offer</button></form>@endif
    @endif
    @if ($st === 'accepted')
        @if ($letter && ($letter->data['status'] ?? '') === 'issued')
            <p>Appointment letter <a href="{{ route('records.show', ['register' => 'appointment_letters', 'id' => $letter->id]) }}">{{ $letter->data['number'] ?? '' }}</a> is issued.</p>
        @elseif ($can['add'] ?? false)
            <form method="POST" action="{{ route('hr.offer.do', ['id' => $rec->id, 'do' => 'letter']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Make the appointment letter</button></form>
        @endif
    @endif
</div>
