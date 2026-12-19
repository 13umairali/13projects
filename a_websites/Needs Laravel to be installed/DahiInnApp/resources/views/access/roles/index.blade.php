{{-- Dahiinn P1.S2 ID-0043 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="head">
    <h1>Roles &amp; Permissions</h1>
</div>

<p class="muted">
    Every person gets the permissions of his role. You can see, and change, only roles ranked below you.
    A change to a role affects everybody with that role in your hotel account. Single people can be given more or less on their own page.
    Multi-factor sign-in arrives in Phase 7.
</p>

<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Role</th><th>Rank</th><th>Reach</th><th>People</th><th>Changed from standard</th><th></th></tr></thead>
        <tbody>
        @forelse ($roles as $key => $def)
            <tr>
                <td>{{ $def['label'] }}</td>
                <td>{{ $def['rank'] }}</td>
                <td>{{ ['account' => 'Whole chain', 'properties' => 'Several properties', 'property' => 'One property'][$def['scope']] ?? $def['scope'] }}</td>
                <td>{{ $counts[$key] ?? 0 }}</td>
                <td>{{ ($overrides[$key] ?? 0) > 0 ? $overrides[$key] . ' setting(s)' : 'standard' }}</td>
                <td class="right"><a class="btn btn-sm" href="{{ route('access.roles.show', $key) }}">{{ $canEdit ? 'Open' : 'View' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">There are no roles ranked below you.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
