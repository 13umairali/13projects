{{-- Dahiinn P11.S3 ID-0040 LOCKED R1 --}}
{{-- Dahiinn P11.S3 ID-0007 LOCKED R1: the Dahiinn Assistant chat (10.2 figures tables, 10.3 drafts to approve, 10.4 documents) --}}
@extends('layouts.app')

@section('title', $settings['agent_name'])

@section('content')
<style>
    .ag-wrap { display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 16px; align-items: start; }
    .ag-side { display: flex; flex-direction: column; gap: 6px; }
    .ag-chat { display: block; padding: 8px 10px; border-radius: 8px; border: 1px solid var(--line); background: var(--card); color: var(--text); overflow-wrap: anywhere; }
    .ag-chat.on { border-color: var(--brand); font-weight: 700; }
    .ag-log { min-height: 260px; max-height: 60vh; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; padding: 4px 2px; }
    .ag-msg { max-width: 82%; padding: 9px 12px; border-radius: 12px; background: var(--bg); border: 1px solid var(--line); overflow-wrap: anywhere; }
    .ag-body { white-space: pre-wrap; }
    .ag-fig { width: 100%; margin-top: 8px; border-collapse: collapse; font-size: .88rem; background: var(--card); color: var(--text); }
    .ag-fig caption { text-align: start; font-weight: 700; padding: 2px 0 6px; }
    .ag-fig th, .ag-fig td { padding: 4px 8px; border-bottom: 1px solid var(--line); text-align: start; }
    .ag-fig td:not(:first-child), .ag-fig th:not(:first-child) { text-align: end; white-space: nowrap; }
    .ag-figwrap { overflow-x: auto; }
    .ag-msg.me { align-self: flex-end; background: var(--brand); color: var(--brand-text); border-color: var(--brand); }
    .ag-msg .ag-tag { display: block; margin-top: 6px; font-size: .78rem; opacity: .75; }
    .ag-links { display: flex; flex-direction: column; gap: 4px; margin-top: 6px; }
    .ag-form { display: flex; gap: 8px; margin-top: 12px; }
    .ag-form textarea { flex: 1; min-height: 48px; max-height: 160px; font: inherit; padding: 9px 12px; border: 1px solid var(--line); border-radius: 10px; background: var(--card); color: var(--text); resize: vertical; }
    .ag-note { padding: 10px 14px; border-radius: 10px; background: var(--warn-bg, #fff3dc); color: var(--warn, #a15c07); margin-bottom: 12px; }
    .ag-drafts { margin-top: 14px; display: flex; flex-direction: column; gap: 10px; }
    .ag-draft { border: 1px solid var(--brand); border-radius: 12px; padding: 10px 12px; background: var(--card); }
    .ag-draft h3 { margin: 0 0 4px; font-size: 1rem; }
    .ag-draft dl { margin: 6px 0; display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: 2px 12px; }
    .ag-draft dt { color: var(--muted, #667); }
    .ag-draft dd { margin: 0; overflow-wrap: anywhere; }
    .ag-draft .ag-act { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
    .ag-draft .ag-res { margin: 6px 0 0; }
    .ag-doc { border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; background: var(--card); }
    .ag-doc h3 { margin: 0 0 4px; font-size: 1rem; }
    .ag-doc .ag-prev { white-space: pre-wrap; margin: 6px 0; overflow-wrap: anywhere; color: var(--muted, #667); }
    .ag-doc .ag-act { display: flex; gap: 8px; flex-wrap: wrap; }
    @media (max-width: 800px) { .ag-wrap { grid-template-columns: minmax(0, 1fr); } .ag-msg { max-width: 94%; } }
</style>

<div class="head">
    <h1>{{ $settings['agent_name'] }}</h1>
    @if ($mayManage)
        <a class="btn" href="{{ route('agent.settings') }}">Assistant settings</a>
    @endif
</div>

@if (! $status['ok'])
    <div class="ag-note" role="alert">{{ $status['reason'] }}</div>
@elseif ($status['mode'] === 'test')
    <div class="ag-note" role="status">Test mode: the AI key is not connected yet. The assistant can only point you to the right screens. Nothing leaves this server.</div>
@endif

<div class="ag-wrap">
    <aside class="card ag-side" aria-label="Your chats">
        <a class="btn btn-primary" href="{{ route('agent') }}">New chat</a>
        @forelse ($chats as $c)
            <a class="ag-chat {{ $current && $current->id === $c->id ? 'on' : '' }}" href="{{ route('agent', ['c' => $c->id]) }}">{{ $c->title }}</a>
        @empty
            <p class="muted" style="margin:6px 0 0">No chats yet.</p>
        @endforelse
        <p class="muted" style="margin:10px 0 0;font-size:.85rem">Used this month: <strong id="ag-used">{{ $status['used'] }}</strong> of {{ $status['limit'] }} requests.</p>
        @if ($current)
            <form method="POST" action="{{ route('agent.delete', $current->id) }}" onsubmit="return confirm('Delete this chat?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-ghost" type="submit">Delete this chat</button>
            </form>
        @endif
    </aside>

    <section class="card" aria-label="Chat">
        <div class="ag-log" id="ag-log" aria-live="polite">
            @if (! count($messages))
                <div class="ag-msg">{{ $settings['greeting'] }}</div>
            @endif
            @foreach ($messages as $m)
                <div class="ag-msg {{ $m->role === 'user' ? 'me' : '' }}">
                    <span class="ag-body">{{ $m->body }}</span>
                    @php
                        $fig = $m->figures ? json_decode($m->figures, true) : null;
                    @endphp
                    @if (is_array($fig) && ! empty($fig['columns']))
                        <div class="ag-figwrap">
                            <table class="ag-fig">
                                <caption>{{ $fig['title'] ?? '' }}</caption>
                                <thead>
                                    <tr>
                                        @foreach ($fig['columns'] as $col)
                                            <th>{{ $col }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (($fig['rows'] ?? []) as $row)
                                        <tr>
                                            @foreach ($row as $cell)
                                                <td>{{ $cell }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    @if ($m->role !== 'user' && $m->source !== 'ai')
                        <span class="ag-tag">{{ $m->source === 'test' ? 'Test mode' : 'Built-in help' }}</span>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="ag-drafts" id="ag-drafts" aria-live="polite">
            @foreach ($drafts as $d)
                <div class="ag-draft" data-id="{{ $d['id'] }}">
                    <h3>Waiting for your approval: {{ $d['label'] }}</h3>
                    @if ($d['summary'] !== '')<p class="muted" style="margin:0">{{ $d['summary'] }}</p>@endif
                    <dl>@foreach ($d['lines'] as $l)<dt>{{ $l[0] }}</dt><dd>{{ $l[1] }}</dd>@endforeach</dl>
                    <div class="ag-act">
                        <button class="btn btn-primary" type="button" data-decision="approve">Approve and save</button>
                        <button class="btn btn-ghost" type="button" data-decision="reject">Reject</button>
                    </div>
                    <p class="muted ag-res" role="status"></p>
                </div>
            @endforeach
        </div>
        <p style="margin:8px 0 0"><a href="{{ route('agent.drafts') }}">All my drafts</a> &middot; <a href="{{ route('agent.documents') }}">My documents</a> &middot; <a href="{{ route('agent.phone') }}">Phone</a> &middot; <a href="{{ route('cameras') }}">Cameras</a></p>
        <form class="ag-form" id="ag-form" autocomplete="off">
            <label class="sr-only" for="ag-input">Your message</label>
            <textarea id="ag-input" maxlength="4000" placeholder="Write your question" @if (! $status['ok']) disabled @endif></textarea>
            <button class="btn btn-primary" type="submit" id="ag-send" @if (! $status['ok']) disabled @endif>Send</button>
        </form>
        <p class="muted" style="margin:8px 0 0;font-size:.82rem">Do not type passwords, card numbers or identity numbers. E-mail addresses and phone numbers are removed before a question is processed.</p>
    </section>
</div>

<script>
(function () {
    var form = document.getElementById('ag-form');
    if (!form) { return; }
    var log = document.getElementById('ag-log');
    var input = document.getElementById('ag-input');
    var send = document.getElementById('ag-send');
    var used = document.getElementById('ag-used');
    var token = document.querySelector('meta[name="csrf-token"]');
    var conv = @json($current ? $current->id : null);
    log.scrollTop = log.scrollHeight;
    var drafts = document.getElementById('ag-drafts');
    var draftBase = @json(url('/assistant/drafts'));

    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) { e.className = cls; }
        if (text !== undefined) { e.textContent = text; }
        return e;
    }
    function decide(box, decision) {
        var res = box.querySelector('.ag-res');
        var btns = box.querySelectorAll('button');
        btns.forEach(function (b) { b.disabled = true; });
        var headers = { 'Accept': 'application/json' };
        if (token) { headers['X-CSRF-TOKEN'] = token.getAttribute('content'); }
        fetch(draftBase + '/' + encodeURIComponent(box.getAttribute('data-id')) + '/' + decision, { method: 'POST', headers: headers, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (x) {
                if (x.ok && x.j.ok) {
                    box.querySelector('.ag-act').remove();
                    box.querySelector('h3').textContent = x.j.status === 'approved' ? 'Approved and saved' : 'Rejected, nothing was saved';
                    res.textContent = (x.j.card && x.j.card.note) ? x.j.card.note : '';
                } else {
                    res.textContent = (x.j && x.j.error) || 'The draft could not be decided.';
                    if (x.j && x.j.card && x.j.card.status && x.j.card.status !== 'pending') { box.querySelector('.ag-act').remove(); } else { btns.forEach(function (b) { b.disabled = false; }); }
                }
            })
            .catch(function () { res.textContent = 'The server could not be reached. Nothing was changed.'; btns.forEach(function (b) { b.disabled = false; }); });
    }
    function wire(box) {
        box.querySelectorAll('button[data-decision]').forEach(function (b) {
            b.addEventListener('click', function () { decide(box, b.getAttribute('data-decision')); });
        });
    }
    function addDoc(d) {
        if (!drafts || !d || !d.id) { return; }
        var box = el('div', 'ag-doc');
        box.appendChild(el('h3', '', d.kind_label + ': ' + d.title));
        box.appendChild(el('p', 'ag-prev', d.body));
        var act = el('div', 'ag-act');
        [['Open and edit', d.url, false], ['Print', d.print_url, true]].forEach(function (x) {
            if (!x[1] || x[1].charAt(0) !== '/') { return; }
            var a = el('a', 'btn', x[0]); a.href = x[1];
            if (x[2]) { a.target = '_blank'; a.rel = 'noopener'; }
            act.appendChild(a);
        });
        box.appendChild(act);
        drafts.appendChild(box);
    }
    function addDraft(d) {
        if (!drafts || !d || !d.id) { return; }
        var box = el('div', 'ag-draft');
        box.setAttribute('data-id', d.id);
        box.appendChild(el('h3', '', 'Waiting for your approval: ' + d.label));
        if (d.summary) { var s = el('p', 'muted', d.summary); s.style.margin = '0'; box.appendChild(s); }
        var dl = el('dl');
        (d.lines || []).forEach(function (l) { dl.appendChild(el('dt', '', l[0])); dl.appendChild(el('dd', '', l[1])); });
        box.appendChild(dl);
        var act = el('div', 'ag-act');
        var a = el('button', 'btn btn-primary', 'Approve and save'); a.type = 'button'; a.setAttribute('data-decision', 'approve');
        var r = el('button', 'btn btn-ghost', 'Reject'); r.type = 'button'; r.setAttribute('data-decision', 'reject');
        act.appendChild(a); act.appendChild(r); box.appendChild(act);
        var res = el('p', 'muted ag-res'); res.setAttribute('role', 'status'); box.appendChild(res);
        drafts.appendChild(box);
        wire(box);
    }
    if (drafts) { drafts.querySelectorAll('.ag-draft').forEach(wire); }

    function figures(fig) {
        var wrap = document.createElement('div');
        wrap.className = 'ag-figwrap';
        var t = document.createElement('table');
        t.className = 'ag-fig';
        var cap = document.createElement('caption');
        cap.textContent = fig.title || '';
        t.appendChild(cap);
        var head = document.createElement('tr');
        (fig.columns || []).forEach(function (c) { var th = document.createElement('th'); th.textContent = c; head.appendChild(th); });
        var thead = document.createElement('thead');
        thead.appendChild(head);
        t.appendChild(thead);
        var tb = document.createElement('tbody');
        (fig.rows || []).forEach(function (r) {
            var tr = document.createElement('tr');
            r.forEach(function (c) { var td = document.createElement('td'); td.textContent = c; tr.appendChild(td); });
            tb.appendChild(tr);
        });
        t.appendChild(tb);
        wrap.appendChild(t);
        return wrap;
    }

    function add(text, me, tag, links, fig) {
        var box = document.createElement('div');
        box.className = 'ag-msg' + (me ? ' me' : '');
        var body = document.createElement('span');
        body.className = 'ag-body';
        body.textContent = text;
        box.appendChild(body);
        if (tag) {
            var t = document.createElement('span');
            t.className = 'ag-tag';
            t.textContent = tag;
            box.appendChild(t);
        }
        if (fig && fig.columns && fig.columns.length) {
            box.appendChild(figures(fig));
        }
        if (links && links.length) {
            var wrap = document.createElement('div');
            wrap.className = 'ag-links';
            links.forEach(function (l) {
                try {
                    var u = new URL(l.url, window.location.href);
                    if (u.origin !== window.location.origin) { return; }
                    var a = document.createElement('a');
                    a.href = u.pathname + u.search;
                    a.textContent = l.label;
                    wrap.appendChild(a);
                } catch (e) {}
            });
            box.appendChild(wrap);
        }
        log.appendChild(box);
        log.scrollTop = log.scrollHeight;
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var text = input.value.trim();
        if (!text || send.disabled) { return; }
        add(text, true);
        input.value = '';
        send.disabled = true;
        var headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
        if (token) { headers['X-CSRF-TOKEN'] = token.getAttribute('content'); }
        fetch(@json(route('agent.ask')), { method: 'POST', headers: headers, credentials: 'same-origin', body: JSON.stringify({ message: text, conversation_id: conv }) })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (res.ok && res.j.ok) {
                    conv = res.j.conversation_id;
                    add(res.j.answer, false, res.j.source === 'ai' ? '' : (res.j.source === 'test' ? 'Test mode' : 'Built-in help'), res.j.links, res.j.figures);
                    (res.j.drafts || []).forEach(addDraft);
                    (res.j.documents || []).forEach(addDoc);
                    if (used) { used.textContent = res.j.used; }
                    send.disabled = false;
                } else {
                    add((res.j && (res.j.reason || res.j.message)) || 'Something went wrong. Please try again.', false, 'Not sent');
                    send.disabled = !(res.j && res.j.code === 'empty');
                    if (res.j && ['limit', 'off', 'plan', 'demo', 'role'].indexOf(res.j.code) >= 0) { input.disabled = true; send.disabled = true; }
                }
            })
            .catch(function () { add('The server could not be reached. Please try again.', false, 'Not sent'); send.disabled = false; });
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.dispatchEvent(new Event('submit', { cancelable: true })); }
    });
})();
</script>
@endsection
