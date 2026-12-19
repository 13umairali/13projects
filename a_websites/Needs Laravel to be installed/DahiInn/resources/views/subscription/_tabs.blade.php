{{-- Dahiinn P6.S3 ID-0009 LOCKED R1 --}}
@php $a = $active ?? ''; @endphp
<nav class="tabs">
    <a href="{{ route('subscription.plan') }}" class="{{ $a === 'plan' ? 'active' : '' }}">Plan</a>
    <a href="{{ route('subscription.trial') }}" class="{{ $a === 'trial' ? 'active' : '' }}">Trial</a>
    <a href="{{ route('subscription.invoices') }}" class="{{ $a === 'invoices' ? 'active' : '' }}">Invoices</a>
    <a href="{{ route('subscription.methods') }}" class="{{ $a === 'methods' ? 'active' : '' }}">Payment method</a>
    <a href="{{ route('subscription.usage') }}" class="{{ $a === 'usage' ? 'active' : '' }}">Usage</a>
</nav>
