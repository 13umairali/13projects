{{-- Dahiinn P1.S2 ID-0034 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Chain & Properties')

@section('content')
<div class="head">
    <h1>Chain &amp; Properties</h1>
    @if ($can['add'])
        <a class="btn btn-primary" href="{{ route('properties.create') }}">+ Add property</a>
    @endif
</div>

<p class="muted">
    Plan limit: {{ $usage['properties'] }} of {{ $limits['properties'] ?? 'unlimited' }} properties used.
    Inactive properties stay readable (history is kept). Suspended and blocked properties cannot be used by their staff.
</p>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>Code</th><th>Name</th><th>City</th><th>Region</th><th>Rooms</th><th>Status</th><th>Change status</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($properties as $property)
            <tr>
                <td>{{ $property->code }}</td>
                <td>@if ($can['edit'])<a href="{{ route('properties.edit', $property->id) }}">{{ $property->name }}</a>@else{{ $property->name }}@endif</td>
                <td>{{ $property->city }}{{ $property->country_code ? ', ' . $property->country_code : '' }}</td>
                <td>{{ $property->region ? $property->region->name : '-' }}</td>
                <td>{{ $property->declared_rooms }}</td>
                <td>
                    <span class="badge badge-{{ $property->status }}">{{ $property->status }}</span>
                    @if ($property->status_reason)<div class="muted">{{ $property->status_reason }}</div>@endif
                </td>
                <td>
                    @if ($can['approve'])
                    <form class="inline" method="POST" action="{{ route('properties.status', $property->id) }}">
                        @csrf
                        <select name="status" aria-label="New status">
                            @foreach ($statuses as $s)
                                <option value="{{ $s }}" @selected($s === $property->status)>{{ $s }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="reason" placeholder="Reason (optional)" maxlength="200">
                        <button class="btn btn-sm" type="submit">Apply</button>
                    </form>
                    @endif
                </td>
                <td class="right nowrap">
                    @if ($can['edit'])
                        <a class="btn btn-sm" href="{{ route('properties.edit', $property->id) }}">Edit</a>
                    @endif
                    @if ($can['delete'])
                    <form class="inline" method="POST" action="{{ route('properties.destroy', $property->id) }}" onsubmit="return confirm('Remove this property? It can be restored later.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                    </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No properties yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($removed->count() > 0)
    <h2>Removed properties</h2>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Code</th><th>Name</th><th>City</th><th></th></tr></thead>
            <tbody>
            @foreach ($removed as $property)
                <tr>
                    <td>{{ $property->code }}</td>
                    <td>{{ $property->name }}</td>
                    <td>{{ $property->city }}</td>
                    <td class="right">
                        <form class="inline" method="POST" action="{{ route('properties.restore', $property->id) }}">
                            @csrf
                            <button class="btn btn-sm" type="submit">Restore</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
