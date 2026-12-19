{{-- Dahiinn P2.S2 ID-0019 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $rec->title ?: $reg['label'])

@section('content')
@php $key = $reg['key']; @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ \App\Support\Registers::url($key) }}">{{ $reg['label'] }}</a></div>
        <h1>{{ $rec->title ?: '-' }}</h1>
    </div>
    <div class="inline">
        @if ($can['edit'])<a class="btn btn-primary" href="{{ route('records.edit', ['register' => $key, 'id' => $rec->id]) }}">Edit</a>@endif
    </div>
</div>
<div class="card">
    <dl class="facts">
        @foreach ($reg['parsed'] as $f)
            <dt>{{ $f['label'] }}</dt>
            <dd>
                @if ($f['type'] === 'file')
                    @if (!empty($rec->data['_files'][$f['name']]))<a href="{{ route('records.file', ['register' => $key, 'id' => $rec->id, 'field' => $f['name']]) }}">{{ $values[$f['name']] }}</a>@else - @endif
                @else
                    {!! nl2br(e($values[$f['name']] ?? '')) ?: '-' !!}
                @endif
            </dd>
        @endforeach
    </dl>
</div>
@if (!empty($reg['show_extra']))
    @include($reg['show_extra'])
@endif
@endsection
