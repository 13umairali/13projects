{{-- Dahiinn P1.S2 ID-0044 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $cols = [];
    foreach ($rows as $row) {
        foreach ($row['actions'] as $a) {
            if (!in_array($a, $cols, true)) {
                $cols[] = $a;
            }
        }
    }
    $labels = \App\Support\Screens::ACTION_LABELS;
@endphp
<div class="head">
    <h1>{{ $title }}</h1>
    <a class="btn btn-ghost" href="{{ $backUrl }}">{{ $backLabel }}</a>
</div>
<p class="muted">{{ $subtitle }}</p>

@if (!$canEdit)
    <div class="alert alert-warn">You can look at this page, but you may not change it.</div>
@endif

<form method="POST" action="{{ $formAction }}">
    @csrf
    @method('PUT')
    <div class="table-wrap">
        <table class="list matrix">
            <thead>
            <tr>
                <th>Screen</th>
                @foreach ($cols as $c)
                    <th class="center">{{ $labels[$c] ?? $c }}</th>
                @endforeach
                <th>Reach (properties)</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($rows as $screen => $row)
                <tr>
                    <td>
                        <strong>{{ $row['label'] }}</strong>
                        <div class="muted">{{ $row['note'] }}</div>
                    </td>
                    @foreach ($cols as $c)
                        <td class="center">
                            @if (isset($row['cells'][$c]))
                                @php $cell = $row['cells'][$c]; @endphp
                                <input type="checkbox" name="perm[{{ $screen }}][actions][]" value="{{ $c }}"
                                       @checked($cell['allowed']) @disabled(!$cell['editable'])
                                       aria-label="{{ $row['label'] }}: {{ $labels[$c] ?? $c }}">
                                @if ($cell['source'] !== 'default')
                                    <div class="muted small">{{ $cell['source'] === 'user' ? 'changed for this person' : 'changed for this role' }}</div>
                                @endif
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                    @endforeach
                    <td>
                        @if (count($row['choices']) > 0)
                            <select name="perm[{{ $screen }}][scope]" aria-label="Reach for {{ $row['label'] }}" @disabled(!$canEdit)>
                                @foreach ($row['choices'] as $level => $label)
                                    <option value="{{ $level }}" @selected($row['scope'] === $level)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <span class="muted">{{ \App\Support\ScopeLevel::LABELS[$row['scope']] ?? '-' }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <p class="muted" style="margin-top:10px">
        One reach per screen: it applies to every ticked action of that screen. Reach can never be wider than the person's own properties.
        You can only change what you hold yourself, and never give a wider reach than your own.
    </p>

    @if ($canEdit)
        <button class="btn btn-primary" type="submit">Save permissions</button>
    @endif
</form>

@if ($canEdit)
    <form method="POST" action="{{ $resetAction }}" style="margin-top:12px" onsubmit="return confirm('Remove all changes and go back to the standard permissions?')">
        @csrf
        <button class="btn btn-danger" type="submit">Back to standard permissions</button>
    </form>
@endif
@endsection
