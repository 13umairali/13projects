{{-- Dahiinn P1.S1 ID-0071 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Plans')

@section('content')
<div class="head">
    <h1>Plans</h1>
    <a class="btn btn-primary" href="{{ route('platform.plans.create') }}">+ Add plan</a>
</div>
@include('platform._nav', ['active' => 'plans'])

<p class="muted">Active, public plans appear on the front page in this order. Prices and limits marked "placeholder" are defaults: please confirm or change them.</p>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>Order</th><th>Plan</th><th>Price</th><th>Properties</th><th>Rooms</th><th>Users</th><th>Trial</th><th>Shown</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($plans as $plan)
            <tr>
                <td>{{ $plan->sort_order }}</td>
                <td>
                    <a href="{{ route('platform.plans.edit', $plan->id) }}">{{ $plan->name }}</a>
                    <div class="muted">{{ $plan->code }}</div>
                    @if ($plan->is_default_value)<span class="badge badge-pending">placeholder</span>@endif
                </td>
                <td>{{ $plan->priceLabel ?? \App\Support\Money::format((int) $plan->price_minor, (string) $plan->currency_code) }} / {{ $plan->billing_period }}</td>
                <td>{{ $plan->max_properties ?? 'unlimited' }}</td>
                <td>{{ $plan->max_rooms ?? 'unlimited' }}</td>
                <td>{{ $plan->max_users ?? 'unlimited' }}</td>
                <td>{{ $plan->trial_days !== null ? $plan->trial_days . ' days' : 'platform default' }}</td>
                <td>
                    <span class="badge badge-{{ $plan->is_active ? 'active' : 'inactive' }}">{{ $plan->is_active ? 'active' : 'hidden' }}</span>
                    @if ($plan->is_public)<span class="badge">public</span>@endif
                </td>
                <td class="right nowrap">
                    <a class="btn btn-sm" href="{{ route('platform.plans.edit', $plan->id) }}">Edit</a>
                    <form class="inline" method="POST" action="{{ route('platform.plans.destroy', $plan->id) }}" onsubmit="return confirm('Remove this plan?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="muted">No plans yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
