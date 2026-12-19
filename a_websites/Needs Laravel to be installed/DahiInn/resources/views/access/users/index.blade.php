{{-- Dahiinn P1.S2 ID-0040 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Users & Access')

@section('content')
<div class="head">
    <h1>Users &amp; Access</h1>
    @if ($can['add'])
        <a class="btn btn-primary" href="{{ route('access.users.create') }}">+ Add person</a>
    @endif
</div>

<p class="muted">You see and manage only people ranked below you, inside the properties you may reach. Nobody manages himself here: use My Account for that.</p>

<form method="GET" action="{{ route('access.users.index') }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="User ID, name, e-mail or phone">
    </div>
    <div>
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="">All</option>
            @foreach ($roles as $key => $label)
                <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
            @endforeach
        </select>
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
    @if ($can['delete'])
        <div><label class="check"><input type="checkbox" name="trashed" value="1" @checked($trashed)> Removed only</label></div>
    @endif
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>User ID</th><th>Name</th><th>Role</th><th>Property</th><th>Status</th><th>Last sign-in (UTC)</th><th>Actions</th></tr>
        </thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td><code>{{ $u->user_code }}</code>@if ($u->must_change_password)<div class="muted">must change password</div>@endif</td>
                <td>{{ $u->name }}<div class="muted">{{ $u->email ?: $u->phone }}</div></td>
                <td>{{ \App\Support\Roles::label((string) $u->role_key) }}</td>
                <td>
                    @if ($u->scope === 'account')
                        The whole chain
                    @elseif ($u->scope === 'properties')
                        {{ $u->access_count }} propert{{ (int) $u->access_count === 1 ? 'y' : 'ies' }}
                    @else
                        {{ $u->homeProperty ? $u->homeProperty->name : '-' }}
                    @endif
                </td>
                <td>
                    <span class="badge badge-{{ $u->deleted_at ? 'removed' : $u->status }}">{{ $u->deleted_at ? 'removed' : $u->status }}</span>
                    @if ($u->status_reason)<div class="muted">{{ $u->status_reason }}</div>@endif
                    @if ($u->locked_until && $u->locked_until->isFuture())<div class="muted">locked until {{ $u->locked_until->format('H:i') }} UTC</div>@endif
                </td>
                <td class="nowrap">{{ $u->last_login_at ? $u->last_login_at->format('Y-m-d H:i') : '-' }}</td>
                <td>
                    @if ($u->deleted_at)
                        @if ($rowCan[$u->id]['delete'])
                            <form class="inline" method="POST" action="{{ route('access.users.restore', $u->id) }}">
                                @csrf
                                <button class="btn btn-sm" type="submit">Restore</button>
                            </form>
                        @endif
                    @else
                        @if ($rowCan[$u->id]['edit'])
                            <a class="btn btn-sm" href="{{ route('access.users.edit', $u->id) }}">Edit</a>
                            <a class="btn btn-sm" href="{{ route('access.users.permissions', $u->id) }}">Permissions</a>
                            <form class="inline" method="POST" action="{{ route('access.users.reset', $u->id) }}" onsubmit="return confirm('Set a new temporary password for this person? He must change it at the next sign-in.')">
                                @csrf
                                <button class="btn btn-sm" type="submit">Reset password</button>
                            </form>
                            <form class="inline" method="POST" action="{{ route('access.users.status', $u->id) }}">
                                @csrf
                                <select name="status" aria-label="New status">
                                    @foreach ($statuses as $s)
                                        <option value="{{ $s }}" @selected($s === $u->status)>{{ $s }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="reason" placeholder="Reason" maxlength="200">
                                <button class="btn btn-sm" type="submit">Apply</button>
                            </form>
                        @endif
                        @if ($rowCan[$u->id]['delete'])
                            <form class="inline" method="POST" action="{{ route('access.users.destroy', $u->id) }}" onsubmit="return confirm('Remove this person? The login can be restored later.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                            </form>
                        @endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No people match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $users->links('pagination::bootstrap-4') }}
@endsection
