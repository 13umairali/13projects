{{-- Dahiinn P5.S6 ID-0013 LOCKED R1 --}}
@php
    $svc = app(\App\Services\MarketingService::class);
    $today = app(\App\Services\FrontDeskService::class)->today(auth()->user());
    $state = $svc->promoState($rec, $today);
@endphp
<div class="card" style="margin-top:14px">
    <h3>This promotion is {{ ['paused' => 'paused', 'coming' => 'not started yet', 'running' => 'running', 'ended' => 'ended'][$state] }}: {{ $svc->promoText($rec) }}</h3>
    <p class="muted">The code {{ $rec->data['code'] ?? '' }} can be checked on <a href="{{ route('marketing.promo', ['code' => $rec->data['code'] ?? '']) }}">Check a promo code</a>. It is not applied to a reservation or bill by itself yet.</p>
</div>
