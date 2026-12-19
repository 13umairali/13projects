{{-- Dahiinn P5.S4 ID-0012 LOCKED R1 --}}
@php
    $svc = app(\App\Services\MaintenanceService::class);
    $open = $svc->openOrderOf($rec);
    $today = app(\App\Services\FrontDeskService::class)->today(auth()->user());
    $next = (string) ($rec->data['next_due'] ?? '');
@endphp
<div class="card" style="margin-top:14px">
    <h3>Next due {{ $next }}@if ($next !== '' && $next < $today) (overdue)@endif</h3>
    @if ($open)<p>Open work order: <a href="{{ route('records.show', ['register' => 'work_orders', 'id' => $open->id]) }}">{{ $open->data['number'] ?? '' }}</a> ({{ str_replace('_', ' ', (string) ($open->data['status'] ?? '')) }})</p>@endif
    @if (!$open && ($rec->data['status'] ?? '') === 'active' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('maintenance.schedule.make', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Make the work order now</button></form>
    @endif
    <p class="muted">When the work order is completed, the next due date is set from the day the work was done.</p>
</div>
