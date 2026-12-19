{{-- Dahiinn P5.S6 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Website widget')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.widget_settings.index') }}">Website Widget</a></div>
        <h1>Website widget preview</h1>
    </div>
</div>
@if (!$w)
    <p class="muted">No widget settings yet. Add them in <a href="{{ route('reg.widget_settings.index') }}">Website Widget</a>.</p>
@else
    @php $colour = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($w->data['accent'] ?? '')) ? $w->data['accent'] : '#1E90FF'; @endphp
    <div style="max-width:360px;border:2px solid {{ $colour }};border-radius:12px;padding:16px">
        <h3 style="margin-top:0">{{ $w->data['title'] ?? '' }}</h3>
        <p>{{ $w->data['intro'] ?? '' }}</p>
        @if ($promo)<p>Offer {{ $promo->data['code'] ?? '' }}: {{ $svc->promoText($promo) }} ({{ $svc->promoState($promo, $today) }})</p>@endif
        <span style="display:inline-block;background:{{ $colour }};color:#fff;padding:8px 14px;border-radius:8px">{{ $w->data['button_text'] ?? '' }}</span>
    </div>
    <p>The widget is {{ !empty($w->data['enabled']) ? 'switched on' : 'switched off' }}.</p>
@endif
<p class="muted">This is a preview only. Placing the widget on your hotel website (the public booking box) is not built yet.</p>
@endsection
