{{-- Dahiinn P6.S2 ID-0021 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Network tasks')

@section('content')
<h1>Network</h1>
@include('platform._nav', ['active' => 'network'])
@include('platform.network._tabs', ['a' => 'tasks'])
<form method="POST" action="{{ route('platform.network.tasks.store') }}" class="card" style="margin-bottom:14px">
    @csrf
    <div class="grid">
        <div><label for="code">Code</label><input id="code" name="code" value="{{ old('code') }}" required></div>
        <div><label for="title">Title</label><input id="title" name="title" value="{{ old('title') }}" required></div>
        <div><label for="points">Points</label><input id="points" name="points" value="{{ old('points') }}" required></div>
        <div><label for="description">Description</label><input id="description" name="description" value="{{ old('description') }}"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Add the task</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Task</th><th>Points</th><th>On</th><th></th></tr></thead>
        <tbody>
        @forelse ($tasks as $t)
            <tr><td>{{ $t->title }} <span class="muted">({{ $t->code }})</span></td><td>{{ $t->points }}</td><td>{{ $t->is_active ? 'Yes' : 'No' }}</td>
                <td><form method="POST" action="{{ route('platform.network.tasks.toggle', ['id' => $t->id]) }}" class="inline">@csrf<button class="btn" type="submit">{{ $t->is_active ? 'Switch off' : 'Switch on' }}</button></form></td></tr>
        @empty
            <tr><td colspan="4" class="muted">No task yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<form method="POST" action="{{ route('platform.network.tasks.award') }}" class="card" style="margin:14px 0">
    @csrf
    <div class="grid">
        <div><label for="task">Task done</label><select id="task" name="task">@foreach ($tasks as $t)@if ($t->is_active)<option value="{{ $t->id }}">{{ $t->title }}</option>@endif @endforeach</select></div>
        <div><label for="account">By hotel</label><select id="account" name="account">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
        <div><label for="note">Note</label><input id="note" name="note"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Award the points</button></div>
</form>
<h3>Latest awards</h3>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Date</th><th>Hotel</th><th>Task</th><th>Points</th></tr></thead>
        <tbody>
        @forelse ($awards as $w)
            <tr><td>{{ $w->awarded_on }}</td><td>{{ $w->hotel }}</td><td>{{ $w->task }}</td><td>{{ $w->points }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No award yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
