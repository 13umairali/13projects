{{-- Dahiinn P1.S4 ID-0034 LOCKED R2 --}}
@extends('layouts.app')

@section('title', $tpl ? 'Edit template' : 'Add template')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('templates.index') }}">Document Templates</a></div>
        <h1>{{ $tpl ? 'Edit template' : 'Add template' }}</h1>
    </div>
</div>
<form method="POST" class="card" action="{{ $tpl ? route('templates.update', ['id' => $tpl->id]) : route('templates.store') }}">
    @csrf
    @if ($tpl) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label for="name">Name *</label><input id="name" name="name" value="{{ old('name', $tpl?->name) }}" maxlength="120" required></div>
        <div class="field"><label for="tkey">Key * (small letters, digits, underscore)</label><input id="tkey" name="tkey" value="{{ old('tkey', $tpl?->tkey) }}" maxlength="60" pattern="[a-z0-9_]{2,60}" required></div>
        <div class="field"><label for="subject">Subject</label><input id="subject" name="subject" value="{{ old('subject', $tpl?->subject) }}" maxlength="190"></div>
        <div class="field span-3"><label for="body">Text *</label><textarea id="body" name="body" rows="14" maxlength="10000" required>{{ old('body', $tpl?->body) }}</textarea>
            <div class="hint">Merge fields: @foreach ($fields as $k => $d)<code>&#123;&#123; {{ $k }} &#125;&#125;</code> @endforeach</div></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Save</button> <a class="btn btn-ghost" href="{{ route('templates.index') }}">Cancel</a></div>
</form>
@endsection
