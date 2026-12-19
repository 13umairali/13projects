{{-- Dahiinn P2.S4 ID-0012 LOCKED R2 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $verb = ['check_in' => 'Check in', 'check_out' => 'Check out', 'room_move' => 'Move room'][$mode];
@endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'front_desk']) }}">Front Desk</a></div>
        <h1>{{ $title }}</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('front_desk.arrivals') }}">Arrivals</a><a class="btn" href="{{ route('front_desk.in_house') }}">In-House</a></div>
</div>
<form method="GET" class="toolbar" style="margin-bottom:12px">
    <div class="grow"><label for="q">Find by reservation number, guest name{{ $mode === 'check_in' ? '' : ' or room number' }}</label><input type="text" id="q" name="q" value="{{ $q }}" autofocus></div>
    <div><button class="btn btn-primary" type="submit">Search</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Reservation</th><th>Guest</th><th>Room</th><th>Room type</th><th>Stay</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $r['id']]) }}">{{ $r['number'] }}</a></td>
                <td>{{ $r['guest'] }}</td>
                <td>{{ $r['room'] ?: '-' }}</td>
                <td>{{ $r['type'] }}</td>
                <td>{{ $r['in'] }} to {{ $r['out'] }}</td>
                <td class="right">
                    @if ($canEdit)
                        @if ($mode === 'check_in')<a class="btn btn-primary" href="{{ route('front_desk.check_in.form', ['id' => $r['id']]) }}">{{ $verb }}</a>@endif
                        @if ($mode === 'check_out')<a class="btn btn-primary" href="{{ route('front_desk.check_out.form', ['id' => $r['id']]) }}">{{ $verb }}</a>@endif
                        @if ($mode === 'room_move')<a class="btn btn-primary" href="{{ route('front_desk.move.form', ['id' => $r['id']]) }}">{{ $verb }}</a>@endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">@if ($mode === 'check_in') No confirmed reservation is ready for check-in today (arrival date reached, departure date not yet). Tentative reservations must be confirmed first. @else No guest is in-house. @endif</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
