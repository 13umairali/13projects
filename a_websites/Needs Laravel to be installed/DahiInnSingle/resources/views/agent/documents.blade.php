{{-- Dahiinn P11.S5 ID-0046 LOCKED R1 --}}
{{-- Dahiinn P10.S4 ID-0012 LOCKED R1: the person's own Assistant documents --}}
@extends('layouts.app')

@section('title', 'My documents')

@section('content')
<div class="narrow-wide">
    <div class="head">
        <h1>My documents</h1>
        <a class="btn" href="{{ route('agent') }}">Back to the assistant</a>
    </div>
    <p class="muted">Texts the assistant wrote for you. Only you can see them. Nothing is ever sent from here: check the text, fill in the [brackets], then print it or copy it into your own e-mail or message.</p>
    @forelse ($items as $d)
        <div class="card" style="margin-bottom:12px">
            <p style="margin:0"><strong>{{ $d['title'] }}</strong> <span class="muted">- {{ $d['kind_label'] }} - {{ $d['created_at'] }} UTC</span></p>
            <p class="muted" style="margin:6px 0;white-space:pre-wrap;overflow-wrap:anywhere">{{ $d['body'] }}</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn btn-primary" href="{{ route('agent.document', $d['id']) }}">Open and edit</a>
                <a class="btn" href="{{ route('agent.document.print', $d['id']) }}" target="_blank" rel="noopener">Print</a>
                <form method="POST" action="{{ route('agent.document.delete', $d['id']) }}" onsubmit="return confirm('Delete this document?');">@csrf @method('DELETE')<button class="btn btn-ghost" type="submit">Delete</button></form>
            </div>
        </div>
    @empty
        <div class="card"><p class="muted" style="margin:0">No documents yet. Ask the assistant, for example: write a letter to the staff: new shift times.</p></div>
    @endforelse
</div>
@endsection
