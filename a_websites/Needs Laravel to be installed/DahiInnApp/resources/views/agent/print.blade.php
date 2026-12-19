{{-- Dahiinn P11.S3 ID-0044 LOCKED R1 --}}
{{-- Dahiinn P10.S4 ID-0014 LOCKED R2: an Assistant document as a letter sheet. On screen: a toolbar and a white A4 sheet. On paper: only the letter. --}}
@php
    $h = $header ?? [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $docTitle }} - {{ $h['name'] ?? '' }}</title>
<style id="dp-page">@page { size: A4 portrait; margin: 20mm; }</style>
<style>
html, body { margin: 0; padding: 0; }
body { font-family: Georgia, 'Times New Roman', serif; font-size: 14px; color: #111; background: #e6eaee; }
.bar { font-family: Arial, sans-serif; font-size: 13px; background: #fff; border-bottom: 1px solid #cfd8e0; padding: 10px 14px; display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; position: sticky; top: 0; z-index: 5; }
.bar button { font: inherit; padding: 7px 14px; border-radius: 8px; border: 1px solid #2a72a1; background: #2a72a1; color: #fff; cursor: pointer; }
.bar button.plain { background: #fff; color: #2a72a1; }
.bar input[type=number] { width: 64px; font: inherit; }
.bar .hint { color: #555; flex-basis: 100%; }
.sheet { background: #fff; box-sizing: border-box; width: 210mm; min-height: 297mm; margin: 14px auto; padding: 20mm; box-shadow: 0 2px 14px rgba(0, 0, 0, .18); }
.sheet.land { width: 297mm; min-height: 210mm; }
.lh { width: 100%; border-collapse: collapse; border-bottom: 2px solid #222; margin-bottom: 14px; }
.lh td { vertical-align: top; padding: 0 0 10px; }
.lh .right { text-align: right; width: 32%; }
.lh-name { font-size: 20px; font-weight: bold; font-family: Arial, sans-serif; margin: 0 0 2px; }
.lh-line { font-size: 12px; font-family: Arial, sans-serif; color: #333; margin: 0; }
.lh img { max-height: 60px; max-width: 170px; }
.mono { display: inline-block; width: 52px; height: 52px; line-height: 52px; text-align: center; border-radius: 26px; background: #2a72a1; color: #fff; font-weight: bold; font-size: 18px; font-family: Arial, sans-serif; }
.meta { font-family: Arial, sans-serif; font-size: 12px; color: #444; margin: 0 0 12px; }
h1 { font-size: 16px; margin: 0 0 8px; }
.body { white-space: pre-wrap; line-height: 1.55; overflow-wrap: anywhere; }
.padtop { display: none; }
body.nolh .lh, body.nolh .meta { display: none; }
body.nolh .padtop { display: block; }
@media print {
    html, body { background: #fff; }
    .noprint { display: none !important; }
    .sheet, .sheet.land { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
}
</style>
</head>
<body>
<div class="bar noprint">
    <button type="button" onclick="window.print()">Print</button>
    <button type="button" class="plain" onclick="window.close()">Close</button>
    <label>Page <select id="dp-orient"><option value="portrait">A4 portrait</option><option value="landscape">A4 landscape</option></select></label>
    <label><input type="checkbox" id="dp-lh" checked> Print the hotel letterhead</label>
    <label id="dp-padwrap" hidden>Space at the top for the letter pad <input type="number" id="dp-pad" min="0" max="100" value="40"> mm</label>
    <span class="hint">Only the letter is printed, not this bar. Untick the letterhead to print on your own pre-printed letter pad, and set the space your pad needs at the top. In the print window choose A4, and untick "Headers and footers" so no web address is printed.@if (($note ?? '') !== '') {{ $note }}@endif</span>
</div>
<div class="sheet" id="dp-sheet">
    <div class="padtop" id="dp-padtop"></div>
    <table class="lh"><tr>
        <td class="left">
            <p class="lh-name">{{ $h['name'] ?? '' }}</p>
            @if (!empty($h['property']) && $h['property'] !== ($h['name'] ?? ''))<p class="lh-line">{{ $h['property'] }}</p>@endif
            @if (!empty($h['address']))<p class="lh-line">{{ $h['address'] }}</p>@endif
            @if (!empty($h['phone']))<p class="lh-line">Phone: {{ $h['phone'] }}</p>@endif
        </td>
        <td class="right">@if (!empty($h['logo']))<img src="{{ asset('storage/' . $h['logo']) }}" alt="">@else<span class="mono">{{ $h['monogram'] ?? '' }}</span>@endif</td>
    </tr></table>
    <p class="meta">Date issued <strong>{{ $h['issued'] ?? '' }}</strong></p>
    @if ($subject !== '')<h1>{{ $subject }}</h1>@endif
    <div class="body">{{ $body }}</div>
</div>
<script>
(function () {
    var o = document.getElementById('dp-orient'), l = document.getElementById('dp-lh'), pg = document.getElementById('dp-page');
    var sheet = document.getElementById('dp-sheet'), pad = document.getElementById('dp-pad'), pw = document.getElementById('dp-padwrap'), pt = document.getElementById('dp-padtop');
    function apply() {
        pg.textContent = '@page { size: A4 ' + o.value + '; margin: 20mm; }';
        sheet.classList.toggle('land', o.value === 'landscape');
        document.body.classList.toggle('nolh', !l.checked);
        pw.hidden = l.checked;
        var mm = Math.max(0, Math.min(100, parseInt(pad.value, 10) || 0));
        pt.style.height = mm + 'mm';
    }
    o.addEventListener('change', apply); l.addEventListener('change', apply); pad.addEventListener('input', apply); apply();
})();
</script>
</body>
</html>
