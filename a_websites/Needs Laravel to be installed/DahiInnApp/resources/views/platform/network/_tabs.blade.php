{{-- Dahiinn P6.S2 ID-0017 LOCKED R1 --}}
@php $a = $a ?? ''; @endphp
<nav class="tabs">
    <a href="{{ route('platform.network.payments') }}" class="{{ $a === 'payments' ? 'active' : '' }}">Payments</a>
    <a href="{{ route('platform.network.referrals') }}" class="{{ $a === 'referrals' ? 'active' : '' }}">Referrers</a>
    <a href="{{ route('platform.network.payouts') }}" class="{{ $a === 'payouts' ? 'active' : '' }}">Payouts</a>
    <a href="{{ route('platform.network.tasks') }}" class="{{ $a === 'tasks' ? 'active' : '' }}">Tasks</a>
</nav>
