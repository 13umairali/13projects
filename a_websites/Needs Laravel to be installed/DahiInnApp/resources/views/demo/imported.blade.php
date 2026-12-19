{{-- Dahiinn P8.S11 ID-0009 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Demo data copied')

@section('content')
<div class="narrow-wide">
    <h1>Demo data copied</h1>

    @if (count($result['rows']))
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>What</th><th>Added</th><th>Already there</th><th>Left out</th></tr></thead>
                <tbody>
                @foreach ($result['rows'] as $r)
                    <tr><td>{{ $r['label'] }}</td><td>{{ $r['added'] }}</td><td>{{ $r['existing'] }}</td><td>{{ $r['skipped'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="muted">"Already there" means your hotel had the same room number, code or e-mail, so nothing was doubled. "Left out" means a record needed something that was not copied.</p>
    @endif

    @foreach ($result['notes'] as $note)
        <div class="alert alert-warn">{{ $note }}</div>
    @endforeach

    @if (count($result['logins']))
        <h2 style="margin-top:20px">New logins</h2>
        <div class="alert alert-warn">These passwords are shown <strong>once</strong> and are not saved in readable form. Download or print this list now and give each password to its person in private. Each person must choose a new password at the first sign-in.</div>
        <div class="table-wrap">
            <table class="table" id="login-table">
                <thead><tr><th>Name</th><th>Role</th><th>User ID</th><th>Temporary password</th></tr></thead>
                <tbody>
                @foreach ($result['logins'] as $l)
                    <tr><td>{{ $l['name'] }}</td><td>{{ $l['role'] }}</td><td><code>{{ $l['code'] }}</code></td><td><code>{{ $l['password'] }}</code></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p>
            <button type="button" class="btn btn-primary" id="dl-logins">Download as CSV</button>
            <button type="button" class="btn btn-ghost" onclick="window.print()">Print</button>
        </p>
        <script>
        (function () {
            var b = document.getElementById('dl-logins');
            if (!b) { return; }
            b.addEventListener('click', function () {
                var rows = [['Name', 'Role', 'User ID', 'Temporary password']];
                document.querySelectorAll('#login-table tbody tr').forEach(function (tr) {
                    var c = tr.querySelectorAll('td'); var r = [];
                    c.forEach(function (td) { r.push(td.textContent.trim()); });
                    rows.push(r);
                });
                var csv = rows.map(function (r) { return r.map(function (x) { return '"' + x.replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
                var a = document.createElement('a');
                a.href = URL.createObjectURL(new Blob(['﻿' + csv], {type: 'text/csv;charset=utf-8'}));
                a.download = 'new-logins.csv';
                document.body.appendChild(a); a.click(); a.remove();
            });
        })();
        </script>
    @endif

    <p style="margin-top:16px"><a class="btn btn-primary" href="{{ route('home') }}">Go to Home</a> <a class="btn btn-ghost" href="{{ route('demo.import') }}">Back to Demo data</a></p>
</div>
@endsection
