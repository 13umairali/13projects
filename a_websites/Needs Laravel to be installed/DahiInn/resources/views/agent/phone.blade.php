{{-- Dahiinn P11.S1 ID-0042 LOCKED R2 --}}
{{-- Dahiinn P11.S1 ID-0018 LOCKED R1: the Phone page (receptionist lines, messages, calls, try a call) --}}
@extends('layouts.app')

@section('title', 'Phone receptionist')

@section('content')
<style>
    .ph-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; }
    .ph-msg { border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; margin-bottom: 10px; background: var(--card); }
    .ph-msg p { margin: 4px 0; overflow-wrap: anywhere; white-space: pre-wrap; }
    .ph-try-log { min-height: 120px; max-height: 40vh; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; margin-bottom: 10px; }
    .ph-bubble { max-width: 85%; padding: 8px 12px; border-radius: 12px; border: 1px solid var(--line); background: var(--bg); overflow-wrap: anywhere; white-space: pre-wrap; }
    .ph-bubble.me { align-self: flex-end; background: var(--brand); color: var(--brand-text); border-color: var(--brand); }
</style>
<div class="narrow-wide">
    <div class="head">
        <h1>Phone receptionist</h1>
        <a class="btn" href="{{ route('agent') }}">Back to the assistant</a>
    </div>

    <div class="card" style="margin-bottom:14px">
        <p style="margin:0"><strong>Phone service:</strong>
            @if ($twilio) Twilio is connected, calls to an enabled line are answered. @else Not connected yet. Calls cannot arrive until the Twilio keys are added to the server; you can still try the receptionist below. @endif
        </p>
        <p class="muted" style="margin:6px 0 0"><strong>Answers:</strong>
            @if ($mode === 'ai') Claude speaks to callers. @else Test mode: a fixed question-and-answer script (message, booking request, put through to a person). @endif
            The receptionist never confirms a booking, never quotes a price and never records the audio. Card numbers are removed.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert" role="alert"><ul style="margin:0;padding-inline-start:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <h2>Messages and booking requests to call back</h2>
    @forelse ($new as $m)
        <div class="ph-msg">
            <p><strong>{{ $m['kind_label'] }}</strong> from {{ $m['name'] !== '' ? $m['name'] : 'a caller' }} <span class="muted">- {{ $m['created_at'] }} UTC</span></p>
            <p>{{ $m['body'] }}</p>
            @foreach ($m['details'] as $k => $v)<p class="muted" style="margin:0">{{ ucfirst(str_replace('_', ' ', $k)) }}: {{ $v }}</p>@endforeach
            <p class="muted">Call back: {{ $m['callback'] !== '' ? $m['callback'] : 'number not available' }}</p>
            <form method="POST" action="{{ route('agent.phone.done', $m['id']) }}">@csrf<button class="btn" type="submit">Mark as handled</button></form>
        </div>
    @empty
        <div class="card" style="margin-bottom:14px"><p class="muted" style="margin:0">Nothing waiting.</p></div>
    @endforelse
    @if (count($done))
        <details style="margin:8px 0 18px"><summary>Handled recently ({{ count($done) }})</summary>
            @foreach ($done as $m)
                <div class="ph-msg"><p><strong>{{ $m['kind_label'] }}</strong> from {{ $m['name'] !== '' ? $m['name'] : 'a caller' }} <span class="muted">- {{ $m['created_at'] }} UTC</span></p><p>{{ $m['body'] }}</p></div>
            @endforeach
        </details>
    @endif

    <h2>Try a call</h2>
    <div class="card" style="margin-bottom:18px">
        <p class="muted" style="margin-top:0">Type what a caller would say. Nothing is dialled. Test calls are not counted against the monthly limit.</p>
        <div class="field">
            <label for="ph-line">Phone line</label>
            <select id="ph-line">
                <option value="">No line (default greeting)</option>
                @foreach ($lines as $l)<option value="{{ $l->id }}">{{ $l->label !== '' ? $l->label : $l->number }}</option>@endforeach
            </select>
        </div>
        <div class="ph-try-log" id="ph-log" aria-live="polite"></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button class="btn btn-primary" type="button" id="ph-start">Start a test call</button>
            <input type="text" id="ph-say" maxlength="500" placeholder="What the caller says" style="flex:1;min-width:200px" disabled>
            <button class="btn" type="button" id="ph-send" disabled>Say it</button>
        </div>
    </div>

    <h2>Phone lines</h2>
    @if (! $mayManage)
        <p class="muted">Only an owner can change the phone lines.</p>
    @endif
    @foreach ($lines as $l)
        <details class="card" style="margin-bottom:10px">
            <summary><strong>{{ $l->label !== '' ? $l->label : $l->number }}</strong> <span class="muted">{{ $l->number }} - {{ $l->enabled ? 'on' : 'off' }}</span></summary>
            @if ($mayManage)
                @include('agent.phone-line', ['l' => $l, 'props' => $props, 'langs' => $langs])
                <form method="POST" action="{{ route('agent.phone.line.delete', $l->id) }}" onsubmit="return confirm('Delete this phone line?');" style="margin-top:8px">@csrf @method('DELETE')<button class="btn btn-ghost" type="submit">Delete this line</button></form>
            @endif
        </details>
    @endforeach
    @if ($mayManage)
        <details class="card" style="margin-bottom:18px"><summary><strong>Add a phone line</strong></summary>
            @include('agent.phone-line', ['l' => null, 'props' => $props, 'langs' => $langs])
        </details>
    @endif

    <h2>Recent calls</h2>
    @forelse ($calls as $c)
        <div class="card" style="margin-bottom:8px">
            <a href="{{ route('agent.phone.call', $c->id) }}">{{ $c->started_at }} UTC</a>
            <span class="muted">- {{ $c->is_test ? 'test call' : 'call' }} - {{ $c->status }} - {{ $c->turns }} turns</span>
            @if ($c->summary !== '')<div class="muted">{{ $c->summary }}</div>@endif
        </div>
    @empty
        <div class="card"><p class="muted" style="margin:0">No calls yet.</p></div>
    @endforelse
</div>

<script>
(function () {
    var log = document.getElementById('ph-log'), start = document.getElementById('ph-start'), say = document.getElementById('ph-say'), send = document.getElementById('ph-send'), line = document.getElementById('ph-line');
    var token = document.querySelector('meta[name="csrf-token"]');
    var callId = null;
    function bubble(text, me) {
        var b = document.createElement('div');
        b.className = 'ph-bubble' + (me ? ' me' : '');
        b.textContent = text;
        log.appendChild(b);
        log.scrollTop = log.scrollHeight;
    }
    function post(body) {
        var h = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
        if (token) { h['X-CSRF-TOKEN'] = token.getAttribute('content'); }
        return fetch(@json(route('agent.phone.try')), { method: 'POST', headers: h, credentials: 'same-origin', body: JSON.stringify(body) })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); });
    }
    function handle(res) {
        if (!res.ok || !res.j.ok) { bubble((res.j && res.j.error) || 'Something went wrong.', false); return; }
        callId = res.j.call_id;
        bubble(res.j.say, false);
        if (res.j.action === 'handover') { bubble('[The caller would now be put through to ' + (res.j.number || 'a person') + '.]', false); }
        var over = res.j.action !== 'listen';
        if (over) { bubble('[The call has ended.]', false); callId = null; }
        say.disabled = over; send.disabled = over; start.disabled = !over;
        if (!over) { say.focus(); }
    }
    start.addEventListener('click', function () {
        log.textContent = '';
        start.disabled = true;
        post({ line_id: line.value }).then(handle).catch(function () { bubble('The server could not be reached.', false); start.disabled = false; });
    });
    function speak() {
        var t = say.value.trim();
        if (!t || !callId) { return; }
        bubble(t, true);
        say.value = '';
        send.disabled = true;
        post({ call_id: callId, text: t }).then(handle).catch(function () { bubble('The server could not be reached.', false); send.disabled = false; });
    }
    send.addEventListener('click', speak);
    say.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); speak(); } });
})();
</script>
@endsection
