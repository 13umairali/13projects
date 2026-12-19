{{-- Dahiinn P8.S6 ID-0011 LOCKED R1 --}}
{{-- Dahiinn P8.S6 ID-0029 LOCKED R3 --}}
@php
    $content = $content ?? 'list';
    $orient = $orient ?? 'portrait';
    $showCharts = $content !== 'list';
    $showList = $content !== 'charts';
    $palette = ($ui['palette'] ?? 'ocean');
@endphp
<!DOCTYPE html>
<html lang="en" data-palette="{{ $palette }}" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} - {{ $header['name'] }}</title>
@if ($showCharts && empty($pdf))<link rel="stylesheet" href="{{ asset('css/dahiinn-charts.css') }}">@endif
<style>
@page { size: A4 {{ $orient }}; margin: 20mm; }
body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0 auto; max-width: 210mm; padding: 10mm; background: #fff; }
.lh { width: 100%; border-collapse: collapse; border-bottom: 2px solid #222; margin-bottom: 10px; }
.lh td { vertical-align: top; padding: 0 0 8px; }
.lh .left { text-align: left; }
.lh .right { text-align: right; width: 30%; }
.lh-name { font-size: 18px; font-weight: bold; margin: 0 0 2px; }
.lh-line { font-size: 11px; color: #333; margin: 0; }
.lh img { max-height: 60px; max-width: 160px; }
.mono { display: inline-block; width: 52px; height: 52px; line-height: 52px; text-align: center; border-radius: 26px; background: #2a72a1; color: #fff; font-weight: bold; font-size: 17px; }
h1 { font-size: 14px; margin: 6px 0 2px; }
.sub { color: #444; margin: 0 0 8px; }
table.rows { width: 100%; border-collapse: collapse; }
table.rows th, table.rows td { border: 1px solid #999; padding: 4px 6px; text-align: left; vertical-align: top; }
table.rows th { background: #e9eef3; }
.note { background: #fff3dc; border: 1px solid #e0c080; padding: 6px 10px; margin-bottom: 8px; }
.foot { margin-top: 10px; color: #555; }
.charts { margin: 6px 0 12px; }
@media print { .noprint { display: none !important; } body { padding: 0; max-width: none; } .dch-card { break-inside: avoid; } }
</style>
</head>
<body>
@if (!empty($notice))<div class="note noprint">{{ $notice }}</div>@endif
@if (empty($pdf))<p class="noprint"><button onclick="window.print()">Print</button> <button onclick="window.close()">Close</button> <span style="color:#555">A4, {{ $orient }}, margin 20 mm</span></p>@endif
<table class="lh"><tr>
    <td class="left">
        <p class="lh-name">{{ $header['name'] }}</p>
        @if ($header['property'] !== '' && $header['property'] !== $header['name'])<p class="lh-line">{{ $header['property'] }}</p>@endif
        @if ($header['address'] !== '')<p class="lh-line">{{ $header['address'] }}</p>@endif
        @if (!empty($header['phone']))<p class="lh-line">Phone: {{ $header['phone'] }}</p>@endif
    </td>
    <td class="right">@if (!empty($header['logo']))<img src="{{ asset('storage/' . $header['logo']) }}" alt="">@else<span class="mono">{{ $header['monogram'] }}</span>@endif</td>
</tr></table>
<h1>{{ $title }}@if (!empty($filters)) <span style="font-weight:normal">(search: {{ $filters }})</span>@endif</h1>
<p class="sub">{{ $periodText ?? 'All dates' }} &middot; {{ $content === 'list' ? 'List' : ($content === 'charts' ? 'Charts' : 'Charts and list') }} &middot; Issued {{ $header['issued'] }}</p>

@if ($showCharts)
    @if (!empty($pdf))
        <p class="note">Charts are drawn by the browser. Use Print (not PDF) to include them, or choose "Save as PDF" in the print window.</p>
    @elseif (!empty($charts) && count($charts['charts']))
        <div class="charts dch-page"><div id="dch-root"></div></div>
        <script src="{{ asset('js/dahiinn-charts.js') }}"></script>
        <script>
        (function () {
            var root = document.getElementById('dch-root');
            if (!window.DahCharts) { return; }
            DahCharts.configure(@json($chartConfig ?? []));
            DahCharts.paint(root, @json($charts));
        })();
        </script>
    @else
        <p class="note">No charts can be drawn for this list yet (it has no choice or date field, or the chart types are switched off in Settings).</p>
    @endif
@endif

@if ($showList)
<table class="rows">
    <thead><tr>@foreach ($columns as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr>@foreach ($r as $cell)<td>{{ $cell }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($columns) }}">Nothing to show.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="foot">{{ count($rows) }} rows. Printed from Dahiinn by {{ auth()->user()?->name }}.</div>
@else
<div class="foot">Printed from Dahiinn by {{ auth()->user()?->name }}.</div>
@endif
@if (!empty($autoprint) && empty($pdf))<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, @if ($showCharts) 900 @else 300 @endif); });</script>@endif
</body>
</html>
