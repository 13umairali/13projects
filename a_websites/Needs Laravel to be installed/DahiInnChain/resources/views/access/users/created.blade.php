{{-- Dahiinn P1.S2 ID-0042 LOCKED R1 --}}
@extends('layouts.app')

@section('title', $heading)

@section('content')
<div class="narrow-wide">
    <h1>{{ $heading }}</h1>

    <div class="card">
        <dl class="facts">
            <dt>Name</dt><dd>{{ $person->name }}</dd>
            <dt>User ID</dt><dd><code>{{ $person->user_code }}</code></dd>
            <dt>Role</dt><dd>{{ \App\Support\Roles::label((string) $person->role_key) }}</dd>
            <dt>Temporary password</dt>
            <dd>
                <code class="secret" id="temp-password">{{ $password }}</code>
                <button type="button" class="btn btn-sm" data-copy="#temp-password">Copy</button>
            </dd>
        </dl>
    </div>

    <div class="alert alert-warn" style="margin-top:14px">
        This password is shown <strong>once</strong>. It is not saved anywhere in readable form. Give it to the person in private.
        At the first sign-in the person must choose his own password. If you lose this page, use "Reset password" to make a new one.
    </div>

    <p><a class="btn btn-primary" href="{{ $backUrl }}">{{ $backLabel }}</a></p>
</div>
@endsection
