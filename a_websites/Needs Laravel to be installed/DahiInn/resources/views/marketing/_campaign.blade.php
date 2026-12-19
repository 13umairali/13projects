{{-- Dahiinn P5.S6 ID-0011 LOCKED R1 --}}
@php
    $svc = app(\App\Services\MarketingService::class);
    $st = $rec->data['status'] ?? 'draft';
    $tpl = \App\Models\Record::query()->where('register', 'mk_templates')->find($rec->data['template'] ?? '');
    $promo = !empty($rec->data['promotion']) ? \App\Models\Record::query()->where('register', 'promotions')->find($rec->data['promotion']) : null;
    $aud = $st === 'sent' ? null : $svc->audience($rec);
    $sample = ($aud && $tpl && count($aud['recipients']) > 0) ? $svc->render($tpl, $aud['recipients'][0], $promo) : null;
@endphp
<div class="card" style="margin-top:14px">
    <h3>This campaign is {{ $st }}</h3>
    @if ($st === 'sent')
        <p>Recorded as sent on {{ $rec->data['sent_on'] ?? '' }} to {{ $rec->data['recipients'] ?? 0 }} guest(s). Left out: {{ $rec->data['skipped_consent'] ?? 0 }} without marketing consent, {{ $rec->data['skipped_contact'] ?? 0 }} without a contact.</p>
    @elseif ($st === 'cancelled')
        <p>Cancelled: {{ $rec->data['cancel_reason'] ?? '' }}</p>
    @elseif ($aud)
        <p>Who would receive it now: {{ count($aud['recipients']) }} guest(s). Left out: {{ $aud['no_consent'] }} without marketing consent, {{ $aud['no_contact'] }} without a contact for the channel.</p>
        @if ($sample)
            <div class="muted">Sample for {{ $aud['recipients'][0]->title }}:</div>
            @if ($sample['subject'] !== '')<div><strong>{{ $sample['subject'] }}</strong></div>@endif
            <div style="white-space:pre-wrap">{{ $sample['body'] }}</div>
        @endif
    @endif
    @if ($st === 'draft' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('marketing.campaign.do', ['id' => $rec->id, 'do' => 'schedule']) }}" class="inline">@csrf<button class="btn" type="submit">Schedule</button></form>
    @endif
    @if (in_array($st, ['draft', 'scheduled'], true) && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('marketing.campaign.do', ['id' => $rec->id, 'do' => 'send']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Record as sent</button></form>
        <form method="POST" action="{{ route('marketing.campaign.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Reason (needed)" size="24" maxlength="500"><button class="btn btn-danger" type="submit">Cancel</button></form>
    @endif
    <p class="muted">No e-mail or SMS provider is connected yet: "Record as sent" saves who the campaign went to, and nothing leaves the system. Guests are included only with a contact for the channel and a given marketing consent (Guests > Consents).</p>
</div>
