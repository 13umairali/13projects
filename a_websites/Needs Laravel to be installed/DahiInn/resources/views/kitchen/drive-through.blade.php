{{-- Dahiinn P11.S1 ID-0047 LOCKED R2 --}}
{{-- Dahiinn P11.S1 ID-0042 LOCKED R1: Kitchen > Drive-Through (new car, cars waiting, window, report) --}}
@extends('layouts.app')

@section('title', 'Drive-Through')

@section('content')
<style>
    .dt-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .dt-car { border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; background: var(--card); }
    .dt-car.over { border-color: #e5484d; box-shadow: 0 0 0 1px #e5484d inset; }
    .dt-no { font-size: 22px; font-weight: 700; }
    .dt-chip { display: inline-block; padding: 2px 10px; border-radius: 999px; border: 1px solid var(--line); font-size: 12px; }
    .dt-chip.ready { background: #1f9d55; color: #fff; border-color: #1f9d55; }
    .dt-clock { font-variant-numeric: tabular-nums; font-weight: 600; }
    .dt-bars { display: flex; align-items: flex-end; gap: 3px; height: 90px; margin: 8px 0; }
    .dt-bars div { flex: 1; background: var(--brand); border-radius: 3px 3px 0 0; min-height: 2px; }
    .dt-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-top: 8px; }
</style>
<div class="narrow-wide">
    <div class="head">
        <h1>Drive-Through</h1>
        <a class="btn" href="{{ route('drive_through.board') }}" target="_blank" rel="noopener">Open the Order-ready board</a>
    </div>

    @if (! $prop)
        <div class="card"><p style="margin:0">Choose a property in the top bar first. Drive-Through works one property at a time.</p></div>
    @else
        @if ($mayWork)
        <h2>A new car</h2>
        <form method="POST" action="{{ route('drive_through.open') }}" class="card" style="margin-bottom:18px">
            @csrf
            <div class="field"><label for="dt-lane">Lane</label>
                <select id="dt-lane" name="lane">@for ($i = 1; $i <= $settings['lanes']; $i++)<option value="{{ $i }}" @selected((int) old('lane', 1) === $i)>Lane {{ $i }}</option>@endfor</select>
            </div>
            <div class="field"><label for="dt-car">Car (colour and make, optional)</label><input id="dt-car" type="text" name="car" maxlength="60" value="{{ old('car') }}"></div>
            <div class="field"><label for="dt-plate">Number plate (optional)</label><input id="dt-plate" type="text" name="plate" maxlength="20" value="{{ old('plate') }}"></div>
            <div class="field"><label for="dt-name">Name (optional)</label><input id="dt-name" type="text" name="customer" maxlength="60" value="{{ old('customer') }}"></div>
            <button class="btn btn-primary" type="submit">Open the ticket</button>
        </form>
        @endif

        <h2>Cars waiting ({{ count($board) }})</h2>
        <p class="muted" style="margin-top:0">Target: {{ \App\Services\DriveThroughService::clock($settings['target_seconds']) }} minutes from the order to the window. A car over the target is shown in red.</p>
        @if (count($board))
            <div class="dt-grid" id="dt-grid">
                @foreach ($board as $c)
                    <div class="dt-car {{ $c['over'] ? 'over' : '' }}">
                        <div class="dt-no">{{ $c['ticket'] }} <span class="muted" style="font-size:14px">Lane {{ $c['lane'] }}</span></div>
                        <div><span class="dt-chip {{ $c['stage'] === 'ready' ? 'ready' : '' }}">{{ $c['stage_label'] }}</span> <span class="dt-clock" data-wait="{{ $c['wait'] }}">{{ \App\Services\DriveThroughService::clock($c['wait']) }}</span></div>
                        @if ($c['car'] !== '' || $c['plate'] !== '' || $c['customer'] !== '')<div class="muted">{{ trim($c['car'] . ' ' . $c['plate'] . ' ' . $c['customer']) }}</div>@endif
                        <div class="dt-row">
                            <a class="btn" href="{{ route('kitchen.order', ['id' => $c['order_id']]) }}">Open the order</a>
                            @if ($mayWork)
                                @if ($c['stage'] === 'ready')
                                    <form method="POST" action="{{ route('drive_through.hand', $c['id']) }}" class="dt-row" style="margin:0">@csrf
                                        <select name="method" aria-label="Paid by"><option value="cash">Cash</option><option value="card">Card</option></select>
                                        <button class="btn btn-primary" type="submit">Hand over and pay</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('drive_through.left', $c['id']) }}" onsubmit="return confirm('Close this car as left?');" style="margin:0">@csrf<button class="btn btn-ghost" type="submit">Car left</button></form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="card" style="margin-bottom:18px"><p class="muted" style="margin:0">No cars waiting.</p></div>
        @endif

        <h2>Report</h2>
        <p>
            @foreach ([1 => 'Today', 7 => 'Last 7 days', 30 => 'Last 30 days'] as $d => $label)
                <a class="btn {{ $days === $d ? 'btn-primary' : '' }}" href="{{ route('drive_through', ['days' => $d]) }}">{{ $label }}</a>
            @endforeach
        </p>
        @if ($report)
            <div class="card" style="margin-bottom:18px">
                <p style="margin:0"><strong>{{ $report['cars'] }}</strong> cars, <strong>{{ $report['handed'] }}</strong> handed over, <strong>{{ $report['left'] }}</strong> left without an order.</p>
                <p style="margin:6px 0 0">Average time at the window: <strong>{{ \App\Services\DriveThroughService::clock($report['avg']) }}</strong> (target {{ \App\Services\DriveThroughService::clock($report['target']) }}); <strong>{{ $report['over'] }}</strong> over the target.</p>
                @if (count($report['lanes']))<p class="muted" style="margin:6px 0 0">@foreach ($report['lanes'] as $ln => $n)Lane {{ $ln }}: {{ $n }} @endforeach</p>@endif
                @php($maxH = max(1, max($report['hours'])))
                <div class="dt-bars" aria-label="Cars by hour of the day">@foreach ($report['hours'] as $h => $n)<div title="{{ $h }}:00 - {{ $n }} cars" style="height: {{ (int) round(100 * $n / $maxH) }}%"></div>@endforeach</div>
                <div class="muted" style="display:flex;justify-content:space-between"><span>00:00</span><span>12:00</span><span>23:00</span> </div>
                <p class="muted" style="margin:6px 0 0">Hours are in {{ $report['tz'] }}.</p>
                @if (count($report['slowest']))
                    <p style="margin:10px 0 2px"><strong>Slowest</strong></p>
                    @foreach ($report['slowest'] as $s)<div class="muted">{{ $s['ticket'] }} on {{ $s['date'] }}: {{ \App\Services\DriveThroughService::clock($s['seconds']) }}</div>@endforeach
                @endif
            </div>
        @endif

        @if ($mayManage)
        <h2>Lanes and target time</h2>
        <form method="POST" action="{{ route('drive_through.settings') }}" class="card" style="margin-bottom:18px">
            @csrf
            <div class="field"><label for="dt-lanes">Number of lanes (1 to 3)</label><input id="dt-lanes" type="number" name="lanes" min="1" max="3" value="{{ $settings['lanes'] }}"></div>
            <div class="field"><label for="dt-target">Target time at the window, in seconds (60 to 1800)</label><input id="dt-target" type="number" name="target_seconds" min="60" max="1800" value="{{ $settings['target_seconds'] }}"></div>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
        @endif
    @endif
</div>
<script>
(function () {
    var clocks = document.querySelectorAll('.dt-clock');
    var start = Date.now();
    function fmt(s) { return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); }
    setInterval(function () {
        var add = Math.floor((Date.now() - start) / 1000);
        clocks.forEach(function (c) { c.textContent = fmt(parseInt(c.getAttribute('data-wait'), 10) + add); });
    }, 1000);
    @if ($prop)
    setTimeout(function () { if (!document.hidden) { location.reload(); } }, 20000);
    @endif
})();
</script>
@endsection
