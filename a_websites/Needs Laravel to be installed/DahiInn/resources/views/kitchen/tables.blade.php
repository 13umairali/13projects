{{-- Dahiinn P3.S4 ID-0010 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Tables')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'kitchen']) }}">Kitchen &amp; Restaurant</a></div>
        <h1>Table board</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('rest_tables') }}">Edit tables</a><a class="btn" href="{{ route('kitchen.pos') }}">POS</a></div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Table</th><th>Section</th><th>Seats</th><th>Now</th><th></th></tr></thead>
        <tbody>
        @forelse ($board as $b)
            <tr>
                <td>{{ $b['table']->title }}</td><td>{{ $b['table']->data['section'] ?? '' }}</td><td>{{ $b['table']->data['seats'] ?? '' }}</td>
                <td>@if (($b['table']->data['active'] ?? true) === false)Not in use @elseif ($b['order'])<a href="{{ route('kitchen.order', ['id' => $b['order']->id]) }}">Occupied: {{ $b['order']->data['number'] ?? '' }}</a>@else Free @endif</td>
                <td class="right">@if ($canAdd && !$b['order'] && ($b['table']->data['active'] ?? true) !== false)
                    <form method="POST" action="{{ route('kitchen.order.open') }}" class="inline">@csrf<input type="hidden" name="type" value="dine_in"><input type="hidden" name="table" value="{{ $b['table']->id }}"><button class="btn" type="submit">Open an order</button></form>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No tables yet. Add them with "Edit tables".</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
