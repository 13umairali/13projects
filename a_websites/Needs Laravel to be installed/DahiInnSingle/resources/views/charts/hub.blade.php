{{-- Dahiinn P8.S5 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Charts & Power BI')

@section('content')
<div class="dch-page">
    <div class="dch-head">
        <div>
            <h1>Charts &amp; Power BI</h1>
            <p class="muted">Charts, graphs and dashboards for the whole hotel. Every section also shows its own chart band at its front page.</p>
        </div>
    </div>

    <div class="home-grid" style="margin-bottom:18px">
        @if ($reports)
            <a class="home-tile" href="{{ route('charts.overview') }}"><span class="name">Hotel overview</span></a>
            <a class="home-tile" href="{{ route('charts.gallery') }}"><span class="name">Chart Gallery</span></a>
        @endif
        <a class="home-tile" href="{{ route('settings.index') }}"><span class="name">Chart settings and colour theme</span></a>
    </div>
    @unless ($reports)
        <div class="card" style="margin-bottom:14px"><p class="muted" style="margin:0">The Hotel overview and the Chart Gallery need permission for Reports &amp; Analytics. The sections below show their own charts.</p></div>
    @endunless

    <h2>Charts at the front of each section</h2>
    @if (count($mods))
        <div class="home-grid">
            @foreach ($mods as $m)
                <a class="home-tile" href="{{ $m['url'] }}"><span class="name">{{ $m['label'] }}</span></a>
            @endforeach
        </div>
    @else
        <div class="card"><p class="muted" style="margin:0">No section has charts for you right now.</p></div>
    @endif

    <h2>Printing</h2>
    <div class="card">
        <p style="margin:0">On every chart page use <strong>Print charts only</strong>, <strong>Print charts and tables</strong> (or text), or <strong>Print without charts</strong>. Each chart card also has its own print button and PNG, SVG and CSV export, if exports are on in Settings.</p>
    </div>
</div>
@endsection
