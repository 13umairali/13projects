{{-- Dahiinn P2.S2 ID-0017 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Booking engine settings')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'reservations']) }}">Reservations</a></div>
        <h1>Booking engine settings</h1>
    </div>
</div>
@if (!$ready)
    <div class="card"><p>Choose one property in the top bar first. These settings belong to a single property.</p></div>
@else
<form method="POST" action="{{ route('reservations.engine.save') }}" class="card">
    @csrf
    <div class="form-grid">
        @foreach ($reg['parsed'] as $f)
            @include('engine._field', ['f' => $f, 'value' => $values[$f['name']] ?? null, 'currency' => $currency, 'masked' => [], 'canReveal' => false, 'isEdit' => !empty($values)])
        @endforeach
    </div>
    @if ($canEdit)
        <div class="savebar"><button class="btn btn-primary" type="submit">Save</button></div>
    @else
        <p class="muted">Only a manager may change these settings.</p>
    @endif
    <p class="muted">The public page where guests book by themselves is not part of this sub-phase. These settings are already checked for reservations whose source is "Online".</p>
</form>
@endif
@endsection
