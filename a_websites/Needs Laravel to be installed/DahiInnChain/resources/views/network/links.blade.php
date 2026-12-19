{{-- Dahiinn P6.S2 ID-0010 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Invitation link')

@section('content')
<h1>Invitation link</h1>
@include('network._tabs', ['active' => 'links', 'type' => $type])
<div class="card">
    <p>{{ $owner }}</p>
    <label>Your code</label>
    <input type="text" value="{{ $code }}" readonly onclick="this.select()">
    <label>Your link</label>
    <input type="text" value="{{ $link }}" readonly onclick="this.select()">
    <p class="muted">Share this link or code with a hotel. When the platform owner links that hotel to your code and the hotel pays its subscription, {{ $percent }}% of each payment is credited to your wallet.</p>
    <p>Hotels linked to you: <strong>{{ $count }}</strong></p>
</div>
@endsection
