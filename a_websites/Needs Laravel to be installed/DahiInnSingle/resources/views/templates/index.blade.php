{{-- Dahiinn P1.S4 ID-0033 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Document Templates')

@section('content')
@php $perm = app(\App\Services\PermissionService::class); $u = auth()->user(); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'activity']) }}">{{ \App\Support\T::module('activity') }}</a></div>
        <h1>Document Templates</h1>
    </div>
    @if ($perm->can($u, 'templates', 'add'))<a class="btn btn-primary" href="{{ route('templates.create') }}">+ Add template</a>@endif
</div>
<p class="muted">Letters for guests and staff. Write the merge fields in double curly brackets: <code>&#123;&#123; guest_name &#125;&#125;</code>. Every printed letter carries the hotel name, logo or monogram, property address and the date issued.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Name</th><th>Key</th><th>Subject</th><th class="right">Actions</th></tr></thead>
        <tbody>
        @forelse ($rows as $t)
            <tr>
                <td>{{ $t->name }}</td><td><code>{{ $t->tkey }}</code></td><td>{{ $t->subject }}</td>
                <td class="right nowrap">
                    <a class="btn btn-sm" href="{{ route('templates.preview', ['id' => $t->id]) }}" target="_blank" rel="noopener">Preview / print</a>
                    @if ($perm->can($u, 'templates', 'edit'))<a class="btn btn-sm" href="{{ route('templates.edit', ['id' => $t->id]) }}">Edit</a>@endif
                    @if ($perm->can($u, 'templates', 'delete'))
                        <form method="POST" action="{{ route('templates.destroy', ['id' => $t->id]) }}" class="inline" data-confirm="Delete this template?">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">No templates yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="card" style="margin-top:14px">
    <strong>Merge fields you can use</strong>
    <dl class="facts" style="margin-top:8px">
        @foreach ($fields as $k => $d)<dt><code>&#123;&#123; {{ $k }} &#125;&#125;</code></dt><dd>{{ $d }}</dd>@endforeach
    </dl>
</div>
@endsection
