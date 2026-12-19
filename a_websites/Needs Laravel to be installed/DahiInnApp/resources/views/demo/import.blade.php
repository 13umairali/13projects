{{-- Dahiinn P8.S11 ID-0008 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Demo data')

@section('content')
<div class="narrow-wide">
    <h1>Copy demo data into your hotel</h1>
    <p class="muted">Start quickly: take the setup, customers, staff or logins of the demo hotel "Meridian Grand Hotel" and make them your own. Nothing you already have is changed or deleted, and an item that already exists (the same room number, guest e-mail or code) is not added a second time. Dates are moved so the demo's "today" is today. Amounts are copied as they are (the demo uses US dollars); change them to your own prices afterwards.</p>

    @if (!$built)
        <div class="alert alert-warn">The demo hotel has not been built yet. Ask the platform owner to run <code>php artisan Dahiinn:demo-hotel</code>.</div>
    @else
        <form method="POST" action="{{ route('demo.import.run') }}" class="card">
            @csrf
            <div class="field">
                <label for="property_id">Put the data into this property</label>
                <select id="property_id" name="property_id" required>
                    @foreach ($properties as $pid => $pname)
                        <option value="{{ $pid }}" @selected(old('property_id', $currentProperty) === (string) $pid)>{{ $pname }}</option>
                    @endforeach
                </select>
            </div>

            @foreach ($packages as $key => $p)
                <div class="field">
                    <label>
                        <input type="checkbox" name="packages[]" value="{{ $key }}" @checked(in_array($key, (array) old('packages', []), true))>
                        <strong>{{ $p['label'] }}</strong>
                    </label>
                    <div class="muted">{{ $p['help'] }}</div>
                    <div class="muted">
                        @foreach ($counts[$key] as $reg => $n)
                            @if ($n > 0)
                                {{ \App\Support\Registers::get($reg)['label'] }}: {{ $n }}&nbsp;&nbsp;
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="field">
                <label>
                    <input type="checkbox" name="logins" value="1" @checked(old('logins'))>
                    <strong>Demo logins</strong>
                </label>
                <div class="muted">Creates {{ count($logins) }} real logins with the demo roles (for example front desk, housekeeping, accountant). Each gets a temporary password that is shown once; the person must choose a new one at the first sign-in. You can stop or remove any of them in Users &amp; Access.</div>
            </div>

            @if (count($history))
                <div class="field">
                    <label>
                        <input type="checkbox" name="again" value="1">
                        Copy again (only if you really want the same parts a second time)
                    </label>
                </div>
            @endif

            <button class="btn btn-primary" type="submit" data-confirm="Copy the ticked demo data into your hotel now?">Copy into my hotel</button>
            <a class="btn btn-ghost" href="{{ route('home') }}">Back</a>
        </form>
    @endif

    @if (count($history))
        <h2 style="margin-top:20px">Copied before</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>When</th><th>What</th><th>Result</th></tr></thead>
                <tbody>
                @foreach ($history as $h)
                    <tr><td>{{ $h->created_at }}</td><td>{{ $h->packages }}</td><td>{{ $h->summary }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
