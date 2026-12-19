{{-- Dahiinn P6.S2 ID-0009 LOCKED R1 --}}
@php $a = $active ?? ''; @endphp
<nav class="tabs">
    <a href="{{ route('network.links') }}" class="{{ $a === 'links' ? 'active' : '' }}">Invitation link</a>
    @if (($type ?? 'account') === 'account')<a href="{{ route('network.tasks') }}" class="{{ $a === 'tasks' ? 'active' : '' }}">Tasks &amp; points</a>@endif
    <a href="{{ route('network.hotels') }}" class="{{ $a === 'hotels' ? 'active' : '' }}">My hotels</a>
    <a href="{{ route('network.earnings') }}" class="{{ $a === 'earnings' ? 'active' : '' }}">Earnings</a>
    <a href="{{ route('network.wallet') }}" class="{{ $a === 'wallet' ? 'active' : '' }}">Wallet</a>
    <a href="{{ route('network.payouts') }}" class="{{ $a === 'payouts' ? 'active' : '' }}">Payouts</a>
</nav>
