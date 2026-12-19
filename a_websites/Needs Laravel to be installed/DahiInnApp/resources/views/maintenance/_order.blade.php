{{-- Dahiinn P8.S2 ID-0013 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'open';
    $cur = app(\App\Services\RecordService::class)->currency();
    $label = str_replace('_', ' ', $st);
@endphp
<div class="card" style="margin-top:14px">
    <h3>This work order is {{ $label }}</h3>
    @if (($rec->data['warranty'] ?? '') === 'yes')<p style="color:var(--warn)">The asset was under warranty when this was reported: ask the vendor before paying for the repair.</p>@endif
    @if (!empty($rec->data['blocked']))<p>The room is out of order for this work.</p>@endif
    @if ($st === 'on_hold' && !empty($rec->data['hold_reason']))<p>On hold: {{ $rec->data['hold_reason'] }}</p>@endif
    @if ($st === 'completed')<p>Done on {{ $rec->data['completed_on'] ?? '' }}: {{ $rec->data['resolution'] ?? '' }} - cost {{ \App\Support\Money::format((int) ($rec->data['cost'] ?? 0), $cur) }}</p>@endif
    @if ($st === 'cancelled')<p>{{ $rec->data['resolution'] ?? '' }}</p>@endif
    @if (in_array($st, ['open', 'on_hold'], true) && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('maintenance.order.do', ['id' => $rec->id, 'do' => 'start']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">{{ $st === 'open' ? 'Start the work' : 'Resume the work' }}</button></form>
        <form method="POST" action="{{ route('maintenance.order.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Reason (needed)" size="24" maxlength="500"><button class="btn btn-danger" type="submit">Cancel</button></form>
    @endif
    @if ($st === 'in_progress' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('maintenance.order.do', ['id' => $rec->id, 'do' => 'complete']) }}" class="inline">@csrf
            <input type="text" name="note" placeholder="What was done (needed)" size="30" maxlength="500">
            <input type="text" name="cost" placeholder="Cost, like 25.00" size="12">
            <button class="btn btn-primary" type="submit">Complete the work</button></form>
        <form method="POST" action="{{ route('maintenance.order.do', ['id' => $rec->id, 'do' => 'hold']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Why on hold (needed)" size="24" maxlength="500"><button class="btn" type="submit">Put on hold</button></form>
    @endif
    <p class="muted">Starting a work order with "take the room out of order" ticked blocks the room (not while a guest is in it). Completing it brings the room back as dirty. Only a work order that is open or on hold can be edited.</p>
</div>
