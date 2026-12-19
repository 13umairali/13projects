{{-- Dahiinn P8.S10 ID-0014 LOCKED R2 --}}
@php $active = $active ?? ''; @endphp
<nav class="tabs">
    <a href="{{ route('platform.dashboard') }}" class="{{ $active === 'dashboard' ? 'active' : '' }}">Dashboard</a>
    <a href="{{ route('platform.accounts.index') }}" class="{{ $active === 'accounts' ? 'active' : '' }}">Hotels</a>
    <a href="{{ route('platform.plans.index') }}" class="{{ $active === 'plans' ? 'active' : '' }}">Plans</a>
    <a href="{{ route('platform.network.payments') }}" class="{{ $active === 'network' ? 'active' : '' }}">Network</a>
    <a href="{{ route('platform.subscription.invoices') }}" class="{{ $active === 'subscription' ? 'active' : '' }}">Billing</a>
    <a href="{{ route('platform.users.index') }}" class="{{ $active === 'users' ? 'active' : '' }}">Logins</a>
    <a href="{{ route('platform.signins') }}" class="{{ $active === 'signins' ? 'active' : '' }}">Sign-ins</a>
    <a href="{{ route('platform.activity') }}" class="{{ $active === 'activity' ? 'active' : '' }}">Activity</a>
    <a href="{{ route('platform.demo') }}" class="{{ $active === 'demo' ? 'active' : '' }}">Demo</a>
    <a href="{{ route('platform.settings') }}" class="{{ $active === 'settings' ? 'active' : '' }}">Settings</a>
</nav>
