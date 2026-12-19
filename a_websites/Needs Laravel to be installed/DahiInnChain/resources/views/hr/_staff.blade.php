{{-- Dahiinn P5.S1 ID-0014 LOCKED R1 --}}
@php
    $cs = app(\App\Services\HrService::class)->contractsOf($rec);
    $cur = app(\App\Services\RecordService::class)->currency();
@endphp
<div class="card" style="margin-top:14px">
    <h3>Contracts</h3>
    @forelse ($cs as $c)
        <div><a href="{{ route('records.show', ['register' => 'contracts', 'id' => $c->id]) }}">{{ $c->data['number'] ?? '' }}</a> - {{ $c->data['kind'] ?? '' }}, from {{ $c->data['start_date'] ?? '' }}, {{ \App\Support\Money::format((int) ($c->data['salary'] ?? 0), $cur) }} - {{ $c->data['status'] ?? '' }}</div>
    @empty
        <p class="muted">No contract yet. Add one under Contracts.</p>
    @endforelse
    @if (!empty($rec->data['application']))<p class="muted">Hired through application <a href="{{ route('records.show', ['register' => 'applications', 'id' => $rec->data['application']]) }}">open it</a>.</p>@endif
</div>
