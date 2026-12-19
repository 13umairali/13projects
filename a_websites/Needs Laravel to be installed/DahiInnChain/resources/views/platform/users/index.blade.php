{{-- Dahiinn P1.S2 ID-0036 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Logins')

@section('content')
<h1>Logins</h1>
@include('platform._nav', ['active' => 'users'])

<form method="GET" action="{{ route('platform.users.index') }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="User ID, name, e-mail, phone or hotel">
    </div>
    <div>
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="">All</option>
            @foreach ($roles as $key => $info)
                <option value="{{ $key }}" @selected($role === $key)>{{ $info['label'] }}</option>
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
    <div><label class="check"><input type="checkbox" name="trashed" value="1" @checked($trashed)> Removed only</label></div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>User ID</th><th>Name</th><th>Role</th><th>Hotel / property</th><th>Status</th><th>Last sign-in (UTC)</th><th>Change</th></tr>
        </thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td><code>{{ $u->user_code }}</code></td>
                <td>{{ $u->name }}<div class="muted">{{ $u->email ?: $u->phone }}</div></td>
                <td>{{ \App\Support\Roles::label((string) $u->role_key) }}</td>
                <td>{{ $u->account_name ?: '-' }}<div class="muted">{{ $u->property_name }}</div></td>
                <td>
                    <span class="badge badge-{{ $u->deleted_at ? 'removed' : $u->status }}">{{ $u->deleted_at ? 'removed' : $u->status }}</span>
                    @if ($u->status_reason)<div class="muted">{{ $u->status_reason }}</div>@endif
                </td>
                <td>{{ $u->last_login_at ?: '-' }}</td>
                <td>
                    @if ($u->deleted_at)
                        <form class="inline" method="POST" action="{{ route('platform.users.restore', $u->id) }}">
                            @csrf
                            <button class="btn btn-sm" type="submit">Restore</button>
                        </form>
                    @else
                        <form class="inline" method="POST" action="{{ route('platform.users.status', $u->id) }}">
                            @csrf
                            <select name="status" aria-label="New status">
                                @foreach ($statuses as $s)
                                    <option value="{{ $s }}" @selected($s === $u->status)>{{ $s }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="reason" placeholder="Reason" maxlength="200">
                            <button class="btn btn-sm" type="submit">Apply</button>
                        </form>
                        <form class="inline" method="POST" action="{{ route('platform.users.reset', $u->id) }}" onsubmit="return confirm('Set a new temporary password for this login? The person must change it at the next sign-in.')">
                            @csrf
                            <button class="btn btn-sm" type="submit">Reset password</button>
                        </form>
                        <form class="inline" method="POST" action="{{ route('platform.users.destroy', $u->id) }}" onsubmit="return confirm('Remove this login? It can be restored later.')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No logins match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $users->links('pagination::bootstrap-4') }}
<p class="muted" style="margin-top:10px">You can change only logins ranked below you, and never your own (use Change Password at the top for that). A reset password is shown once and must be changed at the next sign-in.</p>
@endsection
