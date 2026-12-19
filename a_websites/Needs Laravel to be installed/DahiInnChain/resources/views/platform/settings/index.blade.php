{{-- Dahiinn P1.S1 ID-0075 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Platform settings')

@section('content')
<h1>Platform settings</h1>
@include('platform._nav', ['active' => 'settings'])

<form method="POST" action="{{ route('platform.settings.update') }}" class="card">
    @csrf
    @method('PUT')

    <p class="muted">These are the numbers the rules read. A value marked "default" has not been confirmed by you yet: save the page to confirm or change all of them.</p>

    <div class="form-grid">
        @foreach ($rows as $row)
            <div class="field span-2">
                <label for="{{ $row['name'] }}">{{ $row['label'] }}</label>
                <input type="text" id="{{ $row['name'] }}" name="{{ $row['name'] }}" value="{{ old($row['name'], $row['value']) }}" required>
                <div class="hint">
                    @if ($row['source'] === 'default')
                        <span class="badge badge-pending">default, owner to confirm</span>
                    @else
                        <span class="badge badge-active">set by you</span>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="field span-3">
            <label for="key_features">Key features on the front page (one per line: Title | short text)</label>
            <textarea id="key_features" name="key_features" style="min-height:220px">{{ old('key_features', $featureText) }}</textarea>
            <div class="hint">Leave empty to use the built-in list. Edit this text so that it describes what is live in your product today.</div>
        </div>
    </div>

    <button class="btn btn-primary" type="submit">Save settings</button>
</form>
@endsection
