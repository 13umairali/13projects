{{-- Dahiinn P3.S3 ID-0011 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Supplier portal')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'purchasing']) }}">Purchasing &amp; Suppliers</a></div>
        <h1>Supplier portal</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('suppliers') }}">Suppliers</a></div>
</div>
<p class="muted">Each supplier can get a private link (no password). On that page the supplier sees only its own approved orders and bills, and can confirm an order. Anyone who has the link can open it: send it only to the supplier. Turning a link on again makes a NEW link and the old one stops working.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Supplier</th><th>Link</th><th></th></tr></thead>
        <tbody>
        @forelse ($suppliers as $s)
            @php $tok = $s->data['portal_token'] ?? null; @endphp
            <tr>
                <td>{{ $s->title }}</td>
                <td>@if ($tok)On @if ($canEdit)<br><input type="text" readonly value="{{ route('supplier.portal', ['token' => $tok]) }}" style="width:100%" aria-label="Portal link of {{ $s->title }}" onclick="this.select()">@endif @else Off @endif</td>
                <td class="right">
                    @if ($canEdit)
                    <form method="POST" action="{{ route('purchasing.portal.on', ['id' => $s->id]) }}" class="inline">@csrf<button class="btn" type="submit">{{ $tok ? 'New link' : 'Turn on' }}</button></form>
                    @if ($tok)<form method="POST" action="{{ route('purchasing.portal.off', ['id' => $s->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Turn off</button></form>@endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">No suppliers yet. Add a supplier first.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
