{{-- Dahiinn P6.S3 ID-0013 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Payment method')

@section('content')
<h1>Payment method</h1>
@include('subscription._tabs', ['active' => 'methods'])
<form method="POST" action="{{ route('subscription.methods.store') }}" class="card" style="margin-bottom:14px">
    @csrf
    <p class="muted">Write how you pay, with a name only. Do not type card numbers or full bank account numbers (at most the last 4 digits).</p>
    <div class="grid">
        <div><label for="kind">Kind</label><select id="kind" name="kind">@foreach ($kinds as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
        <div><label for="label">Name</label><input id="label" name="label" value="{{ old('label') }}" required></div>
        <div><label for="details">Details</label><input id="details" name="details" value="{{ old('details') }}"></div>
        <div><label for="is_default">Main way</label><input id="is_default" type="checkbox" name="is_default" value="1"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Save</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Name</th><th>Kind</th><th>Details</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $m)
            <tr><td>{{ $m->label }}@if ($m->is_default) <span class="muted">(main)</span>@endif</td><td>{{ $kinds[$m->kind] ?? $m->kind }}</td><td>{{ $m->details }}</td>
                <td><form method="POST" action="{{ route('subscription.methods.delete', ['id' => $m->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Remove</button></form></td></tr>
        @empty
            <tr><td colspan="4" class="muted">No way of paying saved yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
