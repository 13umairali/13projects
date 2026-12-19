{{-- Dahiinn P11.S3 ID-0053 LOCKED R1 --}}
{{-- Dahiinn P11.S3 ID-0054 LOCKED R1: HR - attendance rules, hotel location, weekly days off, link codes, phones and the app --}}
@extends('layouts.app')

@section('title', 'Attendance setup')

@section('content')
<style>
    .att-code { font-family: monospace; font-size: 30px; letter-spacing: 4px; padding: 10px 14px; border: 2px dashed var(--line); border-radius: 12px; display: inline-block; margin: 8px 0; }
    .att-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; }
    .att-t { width: 100%; border-collapse: collapse; }
    .att-t th, .att-t td { text-align: start; padding: 7px 6px; border-bottom: 1px solid var(--line); }
</style>
<div class="narrow-wide">
    <div class="head"><h1>Attendance setup</h1></div>
    <p><a class="btn" href="{{ route('attendance.live') }}">Back to the attendance day</a></p>

    @if ($errors->any())
        <div class="alert" role="alert"><ul style="margin:0;padding-inline-start:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if (!$prop || !$p)
        <div class="card"><p style="margin:0">Choose one property in the top bar first. The rules, the hotel location and the phones belong to one property.</p></div>
    @else
        @if ($code)
            <div class="card" style="margin-bottom:14px">
                <p style="margin:0"><strong>Link code for {{ $codeName }} (shown once)</strong></p>
                <div class="att-code">{{ $code }}</div>
                <p style="margin:0">Valid until {{ $codeUntil }}. In the app type the server address <strong>{{ $server }}</strong> and this code. Give the code to the person only. It works once.</p>
            </div>
        @endif

        <div class="card" style="margin-bottom:14px">
            <h2 style="margin-top:0">1. The app</h2>
            @if ($apk['path'])
                <p>The app file is ready ({{ round($apk['size'] / 1048576, 1) }} MB, {{ $apk['date'] }}). Share this page with staff, they open it on their phone or tablet and install the app:</p>
                <p><a href="{{ url('/get-attendance-app') }}"><strong>{{ url('/get-attendance-app') }}</strong></a></p>
            @else
                <p>The app file has not been put on the server yet. Build it once in Android Studio (open <code>mobile\attendance-android</code>, then Build &gt; Build APK) and copy the file to <code>storage\app\private\app-releases\dahiinn-attendance.apk</code>. The guide Dahiinn_P11_S3_002_LOCKED.txt has the steps.</p>
            @endif
        </div>

        <div class="card" style="margin-bottom:14px">
            <h2 style="margin-top:0">2. The hotel's circle and the rules</h2>
            <p class="muted">Hotel point now: @if ($p->latitude !== null) {{ $p->latitude }}, {{ $p->longitude }} @else <strong>not set. Nobody can check in until you set it.</strong> @endif</p>
            @if ($mayConfigure)
                <form method="post" action="{{ route('attendance.settings') }}">
                    @csrf
                    <div class="att-grid">
                        <label class="field">Latitude <input type="text" name="latitude" id="att-lat" value="{{ old('latitude', $p->latitude) }}"></label>
                        <label class="field">Longitude <input type="text" name="longitude" id="att-lng" value="{{ old('longitude', $p->longitude) }}"></label>
                    </div>
                    <p><button class="btn" type="button" id="att-here">Use my current location (stand at the hotel)</button> <span class="muted" id="att-here-msg"></span></p>
                    <div class="att-grid">
                        <label class="field">Radius in metres <input type="number" name="radius_m" min="50" max="2000" value="{{ old('radius_m', $set['radius_m']) }}"></label>
                        <label class="field">Worst GPS accuracy allowed (m) <input type="number" name="accuracy_m" min="20" max="300" value="{{ old('accuracy_m', $set['accuracy_m']) }}"></label>
                        <label class="field">Grace before LATE (minutes) <input type="number" name="grace_min" min="0" max="60" value="{{ old('grace_min', $set['grace_min']) }}"></label>
                        <label class="field">Check-in opens before the shift (minutes) <input type="number" name="early_min" min="0" max="180" value="{{ old('early_min', $set['early_min']) }}"></label>
                        <label class="field">Standard shift start <input type="text" name="default_start" maxlength="5" value="{{ old('default_start', $set['default_start']) }}"></label>
                        <label class="field">Standard shift end <input type="text" name="default_end" maxlength="5" value="{{ old('default_end', $set['default_end']) }}"></label>
                        <label class="field">Hotel's weekly day off
                            <select name="weekly_off">@foreach ($days as $n => $nm)<option value="{{ $n }}" @selected((int) old('weekly_off', $set['weekly_off']) === $n)>{{ $nm }}</option>@endforeach</select>
                        </label>
                        <label class="field">Keep selfie photos (days) <input type="number" name="keep_days" min="7" max="365" value="{{ old('keep_days', $set['keep_days']) }}"></label>
                    </div>
                    <p><label><input type="checkbox" name="enabled" value="1" @checked((bool) old('enabled', $set['enabled']))> Selfie attendance is switched on</label></p>
                    <button class="btn" type="submit">Save</button>
                </form>
            @else
                <p class="muted">Radius {{ $set['radius_m'] }} m, grace {{ $set['grace_min'] }} min, weekly day off {{ $days[$set['weekly_off']] }}. A manager of this property can change them.</p>
            @endif
        </div>

        <div class="card" style="margin-bottom:14px">
            <h2 style="margin-top:0">3. Weekly day off of each person</h2>
            <p class="muted">Seven days a week are worked with one day off. Everyone has the hotel's day unless you choose another. A roster entry for a date always wins over the weekly day.</p>
            @if ($mayManage)
            <form method="post" action="{{ route('attendance.off') }}">
                @csrf
                <table class="att-t">
                    @foreach ($staff as $s)
                        <tr><td>{{ $s->data['name'] ?? '' }} <span class="muted">{{ $s->data['code'] ?? '' }}</span></td>
                            <td><select name="off[{{ $s->id }}]">@foreach ($days as $n => $nm)<option value="{{ $n }}" @selected(($off[(string) $s->id] ?? 7) === $n)>{{ $nm }}</option>@endforeach</select></td></tr>
                    @endforeach
                </table>
                <p><button class="btn" type="submit">Save days off</button></p>
            </form>
            @endif
        </div>

        <div class="card">
            <h2 style="margin-top:0">4. Link a phone to a person</h2>
            @if ($mayManage)
                <form method="post" action="{{ route('attendance.code') }}">
                    @csrf
                    <label class="field">Staff member
                        <select name="staff" required>@foreach ($staff as $s)<option value="{{ $s->id }}">{{ $s->data['name'] ?? '' }} ({{ $s->data['code'] ?? '' }})</option>@endforeach</select>
                    </label>
                    <button class="btn" type="submit">Make a link code</button>
                </form>
            @endif
            <h3>Linked phones and open codes</h3>
            <table class="att-t">
                <thead><tr><th>Person</th><th>Phone</th><th>State</th><th>Last seen (UTC)</th><th></th></tr></thead>
                <tbody>
                @forelse ($devices as $d)
                    <tr><td>{{ $d->staff_name }}</td><td>{{ $d->label ?: '-' }}</td>
                        <td>{{ $d->token_hash ? 'Linked ' . substr((string) $d->paired_at, 0, 10) : 'Waiting for the code (until ' . substr((string) $d->code_expires_at, 0, 16) . ')' }}</td>
                        <td>{{ $d->last_seen_at ? substr((string) $d->last_seen_at, 0, 16) : '-' }}</td>
                        <td>@if ($mayManage)<form method="post" action="{{ route('attendance.revoke', ['id' => $d->id]) }}">@csrf<button class="btn" type="submit">Unlink</button></form>@endif</td></tr>
                @empty
                    <tr><td colspan="5" class="muted">No phone is linked yet.</td></tr>
                @endforelse
                </tbody>
            </table>
            <p class="muted">Privacy: the app reads the location only at the moment of check-in or check-out, the selfie is stored privately for {{ $set['keep_days'] }} days and only HR can see it.</p>
        </div>
    @endif
</div>
<script>
(function () {
    var b = document.getElementById('att-here');
    if (!b) { return; }
    b.addEventListener('click', function () {
        var m = document.getElementById('att-here-msg');
        if (!navigator.geolocation) { m.textContent = 'This browser cannot read the location.'; return; }
        m.textContent = 'Reading the location...';
        navigator.geolocation.getCurrentPosition(function (p) {
            document.getElementById('att-lat').value = p.coords.latitude.toFixed(7);
            document.getElementById('att-lng').value = p.coords.longitude.toFixed(7);
            m.textContent = 'Done (accuracy about ' + Math.round(p.coords.accuracy) + ' m). Press Save.';
        }, function () { m.textContent = 'The location was refused. Allow it in the browser or type the numbers.'; }, { enableHighAccuracy: true, timeout: 20000 });
    });
})();
</script>
@endsection
