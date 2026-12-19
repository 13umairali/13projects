{{-- Dahiinn P8.S10 ID-0012 LOCKED R2 --}}
<div class="demo-banner" role="status" style="background:var(--warn-bg);color:var(--warn);border-bottom:2px solid var(--warn);padding:8px 16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;font-size:14px">
    <strong>DEMO HOTEL - reset to default after {{ $dahiinnDemo['hours'] }} hours.</strong>
    <span>
        @if ($dahiinnDemo['edited'] && $dahiinnDemo['expires'])
            Your copy is restored on {{ $dahiinnDemo['expires'] }}.
        @else
            The {{ $dahiinnDemo['hours'] }} hours start with your first change.
        @endif
    </span>
    <form method="POST" action="{{ route('demo.restore') }}" style="margin-inline-start:auto" data-confirm="Restore the demo hotel to its default now? Your changes will be lost.">
        @csrf
        <button type="submit" class="btn btn-ghost">Restore now</button>
    </form>
</div>
