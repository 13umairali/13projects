{{-- Dahiinn P8.S7 ID-0005 LOCKED R1 --}}
{{-- Dahiinn P8.S7 ID-0059 LOCKED R1 --}}
{{-- One printable document (payslip, contract, appointment letter, guest letter): the hotel letterhead, then the text. A4, margin 20 mm. --}}
@php
    $h = $header ?? [];
    $ref = $ref ?? '';
    $cancelled = $cancelled ?? false;
    $note = $note ?? '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $docTitle }} - {{ $h['name'] ?? '' }}</title>
<style id="dp-page">@page { size: A4 portrait; margin: 20mm; }</style>
<style>
body { font-family: Georgia, 'Times New Roman', serif; font-size: 14px; color: #111; margin: 0 auto; max-width: 170mm; padding: 14px; background: #fff; }
.lh { width: 100%; border-collapse: collapse; border-bottom: 2px solid #222; margin-bottom: 14px; }
.lh td { vertical-align: top; padding: 0 0 10px; }
.lh .right { text-align: right; width: 32%; }
.lh-name { font-size: 20px; font-weight: bold; font-family: Arial, sans-serif; margin: 0 0 2px; }
.lh-line { font-size: 12px; font-family: Arial, sans-serif; color: #333; margin: 0; }
.lh img { max-height: 60px; max-width: 170px; }
.mono { display: inline-block; width: 52px; height: 52px; line-height: 52px; text-align: center; border-radius: 26px; background: #2a72a1; color: #fff; font-weight: bold; font-size: 18px; font-family: Arial, sans-serif; }
.meta { font-family: Arial, sans-serif; font-size: 12px; color: #444; margin: 0 0 12px; }
h1 { font-size: 16px; margin: 0 0 8px; }
.body { white-space: pre-wrap; line-height: 1.55; }
.void { color: #a00; font-weight: bold; font-family: Arial, sans-serif; }
.bar { font-family: Arial, sans-serif; font-size: 13px; background: #f1f4f7; border: 1px solid #cfd8e0; border-radius: 8px; padding: 8px 10px; margin-bottom: 12px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
body.nolh .lh { display: none; }
@media print { .noprint { display: none !important; } body { padding: 0; max-width: none; } }
</style>
</head>
<body>
<div class="bar noprint">
    <button type="button" onclick="window.print()">Print</button>
    <button type="button" onclick="window.close()">Close</button>
    <label>Page <select id="dp-orient"><option value="portrait">A4 portrait</option><option value="landscape">A4 landscape</option></select></label>
    <label><input type="checkbox" id="dp-lh" checked> Hotel letterhead</label>
    <span style="color:#555">Margin 20 mm. Untick the letterhead for pre-printed paper.@if ($note !== '') {{ $note }}@endif</span>
</div>
@if ($cancelled)<p class="void">THIS LETTER IS CANCELLED</p>@endif
<table class="lh"><tr>
    <td class="left">
        <p class="lh-name">{{ $h['name'] ?? '' }}</p>
        @if (!empty($h['property']) && $h['property'] !== ($h['name'] ?? ''))<p class="lh-line">{{ $h['property'] }}</p>@endif
        @if (!empty($h['address']))<p class="lh-line">{{ $h['address'] }}</p>@endif
        @if (!empty($h['phone']))<p class="lh-line">Phone: {{ $h['phone'] }}</p>@endif
    </td>
    <td class="right">@if (!empty($h['logo']))<img src="{{ asset('storage/' . $h['logo']) }}" alt="">@else<span class="mono">{{ $h['monogram'] ?? '' }}</span>@endif</td>
</tr></table>
<p class="meta">Date issued <strong>{{ $h['issued'] ?? '' }}</strong>@if ($ref !== '') &middot; Ref {{ $ref }}@endif</p>
@if ($subject !== '')<h1>{{ $subject }}</h1>@endif
<div class="body">{{ $body }}</div>
<script>
(function () {
    var o = document.getElementById('dp-orient'), l = document.getElementById('dp-lh'), pg = document.getElementById('dp-page');
    function apply() {
        pg.textContent = '@page { size: A4 ' + o.value + '; margin: 20mm; }';
        document.body.classList.toggle('nolh', !l.checked);
    }
    o.addEventListener('change', apply); l.addEventListener('change', apply); apply();
})();
</script>
</body>
</html>
