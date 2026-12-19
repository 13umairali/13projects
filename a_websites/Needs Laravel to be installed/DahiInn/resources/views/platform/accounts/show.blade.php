{{-- Dahiinn P1.S1 ID-0070 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $account->name)

@section('content')
<div class="head">
    <h1>{{ $account->name }} <span class="badge badge-{{ $account->trashed() ? 'removed' : $account->status }}">{{ $account->trashed() ? 'removed' : $account->status }}</span></h1>
    <div>
        @if (! $account->trashed())
            <a class="btn" href="{{ route('platform.accounts.edit', $account->id) }}">Edit</a>
            <form class="inline" method="POST" action="{{ route('platform.accounts.workspace', $account->id) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Open workspace</button>
            </form>
        @endif
    </div>
</div>
@include('platform._nav', ['active' => 'accounts'])

<div class="grid cols-2">
    <div class="card">
        <h3>Details</h3>
        <dl class="facts">
            <dt>Type</dt><dd>{{ $account->account_type === 'chain' ? 'Chain / group' : 'Independent hotel' }}</dd>
            <dt>Web address</dt><dd><code>{{ $account->slug }}</code></dd>
            <dt>E-mail</dt><dd>{{ $account->email }}</dd>
            <dt>Contact</dt><dd>{{ $account->phone }}</dd>
            <dt>Owner</dt><dd>{{ $account->owner_name ?: '-' }}</dd>
            <dt>Country</dt><dd>{{ $account->country_code ?: '-' }}</dd>
            <dt>Reporting currency</dt><dd>{{ $account->reporting_currency }}</dd>
            <dt>Time zone</dt><dd>{{ $account->default_timezone }}</dd>
            <dt>Verification</dt><dd>{{ $account->verification_status }}</dd>
            <dt>Registered via</dt><dd>{{ $account->registered_via ?: '-' }}</dd>
            @if ($account->status_reason)
                <dt>Status reason</dt><dd>{{ $account->status_reason }}</dd>
            @endif
        </dl>
    </div>

    <div class="card">
        <h3>Plan and subscription</h3>
        <dl class="facts">
            <dt>Plan</dt><dd>{{ $account->plan ? $account->plan->name : '-' }}</dd>
            <dt>Subscription</dt><dd>@if ($subscription)<span class="badge badge-{{ $subscription->status }}">{{ $subscription->status }}</span>@else - @endif</dd>
            <dt>Trial</dt><dd>{{ $account->trial_starts_at ? $account->trial_starts_at->format('Y-m-d') : '-' }} to {{ $account->trial_ends_at ? $account->trial_ends_at->format('Y-m-d') : '-' }} (UTC)</dd>
            <dt>Properties</dt><dd>{{ $usage['properties'] }} of {{ $limits['properties'] ?? 'unlimited' }}</dd>
            <dt>Rooms (declared)</dt><dd>{{ $usage['rooms'] }} of {{ $limits['rooms'] ?? 'unlimited' }}</dd>
            <dt>Users</dt><dd>{{ $usage['users'] }} of {{ $limits['users'] ?? 'unlimited' }}</dd>
        </dl>
    </div>
</div>

@if (! $account->trashed())
    <h2>Status</h2>
    <div class="card">
        <form class="inline" method="POST" action="{{ route('platform.accounts.status', $account->id) }}">
            @csrf
            <select name="status" aria-label="New status">
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected($s === $account->status)>{{ $s }}</option>
                @endforeach
            </select>
            <input type="text" name="reason" placeholder="Reason (shown to the hotel's users)" maxlength="200" style="min-width:260px">
            <button class="btn" type="submit">Apply</button>
        </form>
        <p class="muted" style="margin:8px 0 0">Users of a hotel that is not active see the reason after they type the correct password.</p>
    </div>
@endif

<h2>Properties</h2>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Code</th><th>Name</th><th>City</th><th>Rooms</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($properties as $property)
            <tr>
                <td>{{ $property->code }}</td>
                <td>{{ $property->name }}</td>
                <td>{{ $property->city }}{{ $property->country_code ? ', ' . $property->country_code : '' }}</td>
                <td>{{ $property->declared_rooms }}</td>
                <td><span class="badge badge-{{ $property->trashed() ? 'removed' : $property->status }}">{{ $property->trashed() ? 'removed' : $property->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No properties.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid cols-2" style="margin-top:14px">
    <div class="card">
        <h3>Logins (first 15)</h3>
        @forelse ($users as $user)
            <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:4px">
                <span><code>{{ $user->user_code }}</code> {{ $user->name }}</span>
                <span class="muted">{{ \App\Support\Roles::label((string) $user->role_key) }} - {{ $user->status }}</span>
            </div>
        @empty
            <p class="muted">No logins.</p>
        @endforelse
    </div>
    <div class="card">
        <h3>Recent activity</h3>
        @forelse ($activity as $row)
            <div style="margin-bottom:4px"><span class="muted">{{ $row->created_at }}</span> {{ $row->action }}</div>
        @empty
            <p class="muted">Nothing recorded yet.</p>
        @endforelse
    </div>
</div>

@if (auth()->user()->isOriginalOwner())
    <h2>Danger zone</h2>
    <div class="card">
        @if ($account->trashed())
            <form class="inline" method="POST" action="{{ route('platform.accounts.restore', $account->id) }}">
                @csrf
                <button class="btn" type="submit">Restore this hotel account</button>
            </form>
        @else
            <form class="inline" method="POST" action="{{ route('platform.accounts.destroy', $account->id) }}" onsubmit="return confirm('Remove this hotel account? Its users can no longer sign in. It can be restored later.')">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit">Remove this hotel account</button>
            </form>
            <p class="muted" style="margin:8px 0 0">Only the Platform Owner (Original) can remove or restore a hotel account. Removing keeps all data and can be undone.</p>
        @endif
    </div>
@endif
@endsection
