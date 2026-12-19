{{-- Dahiinn P6.S3 ID-0014 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Usage')

@section('content')
<h1>Usage</h1>
@include('subscription._tabs', ['active' => 'usage'])
<p>Your plan: <strong>{{ $plan->name ?? 'none' }}</strong></p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>What</th><th>Used</th><th>Plan allows</th><th></th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr><td>{{ $r['label'] }}</td><td>{{ $r['used'] }}</td><td>{{ $r['limit'] === null ? 'unlimited' : $r['limit'] }}</td><td>{{ $r['percent'] === null ? '' : $r['percent'] . '%' }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
