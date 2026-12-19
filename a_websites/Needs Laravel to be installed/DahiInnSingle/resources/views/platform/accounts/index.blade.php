{{-- Dahiinn P1.S1 ID-0067 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Hotel accounts')

@section('content')
<div class="head">
    <h1>Hotel accounts</h1>
    <a class="btn btn-primary" href="{{ route('platform.accounts.create') }}">+ Add hotel account</a>
</div>
@include('platform._nav', ['active' => 'accounts'])

<form method="GET" action="{{ route('platform.accounts.index') }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Name, e-mail or phone">
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            @foreach ($statuses as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All</option>
            <option value="independent" @selected($type === 'independent')>Independent hotel</option>
            <option value="chain" @selected($type === 'chain')>Chain / group</option>
        </select>
    </div>
    <div>
        <label class="check"><input type="checkbox" name="trashed" value="1" @checked($trashed)> Removed only</label>
    </div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>Hotel</th><th>Type</th><th>Plan</th><th>Properties</th><th>Status</th><th>Trial ends</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($accounts as $a)
            <tr>
                <td><a href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a><div class="muted">{{ $a->email }}</div></td>
                <td>{{ $a->account_type === 'chain' ? 'Chain / group' : 'Independent' }}</td>
                <td>{{ $a->plan ? $a->plan->name : '-' }}</td>
                <td>{{ $a->properties_count }}</td>
                <td><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
                <td>{{ $a->trial_ends_at ? $a->trial_ends_at->format('Y-m-d') : '-' }}</td>
                <td class="right nowrap">
                    @if ($trashed)
                        @if (auth()->user()->isOriginalOwner())
                            <form class="inline" method="POST" action="{{ route('platform.accounts.restore', $a->id) }}">
                                @csrf
                                <button class="btn btn-sm" type="submit">Restore</button>
                            </form>
                        @endif
                    @else
                        <a class="btn btn-sm" href="{{ route('platform.accounts.show', $a->id) }}">View</a>
                        <a class="btn btn-sm" href="{{ route('platform.accounts.edit', $a->id) }}">Edit</a>
                        <form class="inline" method="POST" action="{{ route('platform.accounts.workspace', $a->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary" type="submit">Open workspace</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No hotel accounts match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $accounts->links('pagination::bootstrap-4') }}
@endsection
