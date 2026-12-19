{{-- Dahiinn P6.S3 ID-0016 LOCKED R1 --}}
@php $a = $a ?? ''; @endphp
<nav class="tabs">
    <a href="{{ route('platform.subscription.invoices') }}" class="{{ $a === 'invoices' ? 'active' : '' }}">Invoices</a>
    <a href="{{ route('platform.subscription.subscriptions') }}" class="{{ $a === 'subscriptions' ? 'active' : '' }}">Subscriptions</a>
</nav>
