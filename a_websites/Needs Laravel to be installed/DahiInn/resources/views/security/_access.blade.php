{{-- Dahiinn P5.S5 ID-0013 LOCKED R1 --}}
@php $st = $rec->data['status'] ?? 'inside'; @endphp
<div class="card" style="margin-top:14px">
    <h3>This person is {{ $st === 'inside' ? 'inside' : 'gone' }}</h3>
    <p>Came in at {{ $rec->data['time_in'] ?? '' }} on {{ $rec->data['on_day'] ?? '' }}@if (!empty($rec->data['time_out'])), left at {{ $rec->data['time_out'] }}@endif.</p>
    @if ($st === 'inside' && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('security.act', ['register' => 'access_log', 'id' => $rec->id, 'do' => 'left']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Mark as left</button></form>
    @endif
</div>
