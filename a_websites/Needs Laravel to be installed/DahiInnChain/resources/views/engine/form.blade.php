{{-- Dahiinn P2.S2 ID-0018 LOCKED R1 --}}
@extends('layouts.app')

@section('title', ($rec ? 'Edit ' : 'Add ') . $reg['singular'])

@section('content')
@php $key = $reg['key']; $isEdit = $rec !== null; $masked = $masked ?? []; @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ \App\Support\Registers::url($key) }}">{{ $reg['label'] }}</a></div>
        <h1>{{ $isEdit ? 'Edit ' . $reg['singular'] : 'Add ' . $reg['singular'] }}</h1>
    </div>
</div>
<form method="POST" enctype="multipart/form-data" class="card"
      action="{{ $isEdit ? route('records.update', ['register' => $key, 'id' => $rec->id]) : route('records.store', ['register' => $key]) }}"
      @if ($reg['offline'] && !$isEdit) data-offline-form data-register="{{ $key }}" data-op="record.create" data-return="{{ \App\Support\Registers::url($key) }}" @endif>
    @csrf
    @if ($isEdit) @method('PUT') @endif
    <div class="form-grid">
        @foreach (array_filter($reg['parsed'], fn ($x) => empty($x['hidden'])) as $f)
            @include('engine._field', ['f' => $f, 'value' => $values[$f['name']] ?? null, 'currency' => $currency, 'masked' => $masked, 'canReveal' => $canReveal, 'isEdit' => $isEdit])
        @endforeach
    </div>
    <div class="savebar">
        <button class="btn btn-primary" type="submit">Save</button>
        <a class="btn btn-ghost" href="{{ \App\Support\Registers::url($key) }}">Cancel</a>
    </div>
</form>
@endsection
