{{-- Dahiinn P6.S3 ID-0018 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Billing subscriptions')

@section('content')
<h1>Billing</h1>
@include('platform._nav', ['active' => 'subscription'])
@include('platform.subscription._tabs', ['a' => 'subscriptions'])
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Hotel</th><th>Plan</th><th>Status</th><th>Ends</th><th>Days left</th><th></th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr><td>{{ $r['name'] }}</td><td>{{ $r['plan'] }}</td><td>{{ $r['state']['label'] }}</td><td>{{ $r['state']['ends'] }}</td><td>{{ $r['state']['days'] ?? '' }}</td>
                <td>@if ($r['state']['state'] === 'trial' || $r['state']['state'] === 'trial_ended')
                    <form method="POST" action="{{ route('platform.subscription.trial.extend', ['id' => $r['id']]) }}" class="inline">@csrf<input name="days" placeholder="Days" size="4" required><button class="btn" type="submit">Extend the trial</button></form>
                @endif</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
