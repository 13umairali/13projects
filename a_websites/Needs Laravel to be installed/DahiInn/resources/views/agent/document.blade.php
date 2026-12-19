{{-- Dahiinn P11.S1 ID-0040 LOCKED R2 --}}
{{-- Dahiinn P10.S4 ID-0013 LOCKED R1: read, edit, copy and print one Assistant document --}}
@extends('layouts.app')

@section('title', $d['title'])

@section('content')
<div class="narrow-wide">
    <div class="head">
        <h1>{{ $d['kind_label'] }}</h1>
        <a class="btn" href="{{ route('agent.documents') }}">Back to My documents</a>
    </div>
    @if (in_array($d['kind'], ['contract', 'wording']))
        <p class="muted">This text was prepared by the assistant. Have it checked, for example by a lawyer, before you use it.</p>
    @endif
    @if ($d['kind'] === 'guest_reply')
        <p class="muted">Text only. Nothing is sent: copy it into your own e-mail or message after you have checked it.</p>
    @endif
    @if ($errors->any())
        <div class="alert" role="alert"><ul style="margin:0;padding-inline-start:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ route('agent.document.save', $d['id']) }}" class="card">
        @csrf
        @method('PUT')
        <div class="field">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" maxlength="{{ \App\Services\AgentDocumentService::MAX_TITLE }}" value="{{ old('title', $d['title']) }}">
        </div>
        <div class="field">
            <label for="body">Text</label>
            <textarea id="body" name="body" rows="18" maxlength="{{ \App\Services\AgentDocumentService::MAX_BODY }}" style="width:100%;font:inherit">{{ old('body', $d['body']) }}</textarea>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">Save changes</button>
            <button class="btn" type="button" id="doc-copy">Copy the text</button>
            <a class="btn" href="{{ route('agent.document.print', $d['id']) }}" target="_blank" rel="noopener">Print on letterhead</a>
        </div>
        <p class="muted" id="doc-msg" role="status" style="margin:8px 0 0"></p>
    </form>
    <form method="POST" action="{{ route('agent.document.delete', $d['id']) }}" onsubmit="return confirm('Delete this document?');" style="margin-top:12px">
        @csrf
        @method('DELETE')
        <button class="btn btn-ghost" type="submit">Delete this document</button>
    </form>
</div>
<script>
(function () {
    var b = document.getElementById('doc-copy'), t = document.getElementById('body'), m = document.getElementById('doc-msg');
    if (!b) { return; }
    b.addEventListener('click', function () {
        var done = function () { m.textContent = 'Copied.'; };
        var fail = function () { t.focus(); t.select(); m.textContent = 'Select the text and copy it with Ctrl+C.'; };
        if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(t.value).then(done, fail); } else { fail(); }
    });
})();
</script>
@endsection
