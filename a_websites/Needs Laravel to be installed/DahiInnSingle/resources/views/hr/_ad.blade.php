{{-- Dahiinn P5.S1 ID-0009 LOCKED R1 --}}
@php
    $svc = app(\App\Services\HrService::class);
    $st = $rec->data['status'] ?? 'draft';
    $apps = $svc->applicationsOf($rec);
@endphp
<div class="card" style="margin-top:14px">
    <h3>This advertisement is {{ $st }}</h3>
    @if ($can['approve'] ?? false)
        @foreach ([['draft', 'open', 'Publish (open for applications)'], ['open', 'close', 'Close it'], ['open', 'filled', 'All positions filled'], ['closed', 'reopen', 'Open it again']] as [$from, $do, $label])
            @if ($st === $from)
            <form method="POST" action="{{ route('hr.ad.move', ['id' => $rec->id, 'do' => $do]) }}" class="inline">@csrf<button class="btn" type="submit">{{ $label }}</button></form>
            @endif
        @endforeach
    @endif
    <p class="muted">Applications can be added only while the advertisement is open. Applications so far: {{ count($apps) }}.</p>
    @foreach ($apps as $a)
        <div><a href="{{ route('records.show', ['register' => 'applications', 'id' => $a->id]) }}">{{ $a->title }}</a> - {{ $a->data['status'] ?? '' }}</div>
    @endforeach
</div>
