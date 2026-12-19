{{-- Dahiinn P1.S4 ID-0031 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'activity']) }}">{{ \App\Support\T::module('activity') }}</a></div>
        <h1>Approvals</h1>
    </div>
</div>
<div class="tabs">
    <a class="tab {{ $tab === 'pending' ? 'active' : '' }}" href="{{ route('approvals.index', ['tab' => 'pending']) }}">Waiting ({{ $counts['pending'] }})</a>
    <a class="tab {{ $tab === 'mine' ? 'active' : '' }}" href="{{ route('approvals.index', ['tab' => 'mine']) }}">My requests</a>
    <a class="tab {{ $tab === 'decided' ? 'active' : '' }}" href="{{ route('approvals.index', ['tab' => 'decided']) }}">Decided</a>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Request</th><th>Asked by</th><th>When</th><th>Status</th><th class="right">Decision</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td>{{ $r->title }}<div class="muted small">{{ $r->kind }}</div></td>
                <td>{{ $names[$r->requested_by] ?? '-' }}</td>
                <td class="nowrap">{{ $fmt->dateTime($r->created_at, auth()->user()) }}</td>
                <td><span class="badge badge-{{ $r->status === 'approved' ? 'active' : ($r->status === 'rejected' ? 'blocked' : 'pending') }}">{{ $r->status }}</span>
                    @if ($r->decided_by)<div class="muted small">by {{ $names[$r->decided_by] ?? '-' }}@if ($r->decision_note): {{ $r->decision_note }}@endif</div>@endif</td>
                <td class="right">
                    @if ($r->status === 'pending' && $canDecide && (string) $r->requested_by !== $me)
                        <form method="POST" action="{{ route('approvals.decide', ['id' => $r->id]) }}" class="inline">
                            @csrf
                            <input type="text" name="note" placeholder="Note (optional)" maxlength="250" aria-label="Note">
                            <button class="btn btn-sm btn-primary" type="submit" name="decision" value="approve">Approve</button>
                            <button class="btn btn-sm btn-danger" type="submit" name="decision" value="reject">Reject</button>
                        </form>
                    @elseif ($r->status === 'pending' && (string) $r->requested_by === $me)
                        <span class="muted">Waiting for another person</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Nothing here.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $rows->links('pagination::bootstrap-4') }}
@endsection
