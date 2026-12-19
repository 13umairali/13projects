{{-- Dahiinn P8.S13 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Power BI connector')

@section('content')
<div class="narrow-wide">
    <h1>Power BI connector</h1>
    <p class="muted">Let Power BI Desktop or Excel read your hotel's figures as live tables (CSV or JSON). You make a <strong>key</strong>; the program that holds the key can only <strong>read</strong>, only the tables you tick, only the properties you choose, and only until the key expires or you revoke it. Names, phones, e-mails, ID numbers, bank numbers, addresses and free text are never given out; a link to a guest or a staff member is an id only.</p>

    <form method="POST" action="{{ route('powerbi.create') }}" class="card">
        @csrf
        <div class="field">
            <label for="label">Name of this key (so you remember where it is used)</label>
            <input id="label" name="label" type="text" maxlength="80" value="{{ old('label') }}" placeholder="For example: Owner laptop, Power BI Desktop">
        </div>
        <div class="field">
            <label for="days">Works for</label>
            <select id="days" name="days">
                <option value="30">30 days</option>
                <option value="90" selected>90 days</option>
                <option value="180">180 days</option>
                <option value="365">365 days</option>
            </select>
        </div>
        <div class="field">
            <label for="property_id">Properties</label>
            <select id="property_id" name="property_id">
                <option value="">All the properties I may see</option>
                @foreach ($properties as $pid => $pname)
                    <option value="{{ $pid }}">{{ $pname }} only</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Tables</label>
            <div>
                @foreach ($tables as $key => $label)
                    <label style="display:inline-block;min-width:220px;margin:2px 12px 2px 0">
                        <input type="checkbox" name="tables[]" value="{{ $key }}" checked> {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Make the key</button>
        <a class="btn btn-ghost" href="{{ route('home') }}">Back</a>
    </form>

    <h2 style="margin-top:20px">Your keys</h2>
    @if (count($keys))
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Name</th><th>Ends with</th><th>Tables</th><th>Expires</th><th>Last used</th><th>Uses</th><th></th></tr></thead>
                <tbody>
                @foreach ($keys as $k)
                    <tr>
                        <td>{{ $k->label }}</td>
                        <td><code>...{{ $k->token_tail }}</code></td>
                        <td>{{ count(array_filter(explode(',', (string) $k->tables))) }}</td>
                        <td>{{ $k->revoked_at ? 'Revoked' : $k->expires_at }}</td>
                        <td>{{ $k->last_used_at ?: 'never' }}</td>
                        <td>{{ $k->use_count }}</td>
                        <td>
                            @if (!$k->revoked_at)
                                <form method="POST" action="{{ route('powerbi.revoke', ['id' => $k->id]) }}">
                                    @csrf
                                    <button class="btn btn-danger" type="submit" data-confirm="Revoke this key? Power BI and Excel files that use it will stop refreshing.">Revoke</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="muted">No keys yet.</p>
    @endif
    <p class="muted">The key itself is shown only once, when it is made. If you lose it, revoke it and make a new one.</p>
</div>
@endsection
