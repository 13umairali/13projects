{{-- Dahiinn P11.S3 ID-0049 LOCKED R1 --}}
{{-- Dahiinn P11.S3 ID-0034 LOCKED R1: the form for one camera (owners). The saved address is never shown again; leave it empty to keep it. --}}
<form method="POST" action="{{ route('cameras.save') }}" style="margin-top:10px" autocomplete="off">
    @csrf
    @if ($c)<input type="hidden" name="id" value="{{ $c->id }}">@endif
    <div class="field"><label>Name</label><input type="text" name="name" maxlength="80" value="{{ $c ? $c->name : '' }}"></div>
    <div class="field"><label>Where it is (for example Lobby, Car park)</label><input type="text" name="location" maxlength="80" value="{{ $c ? $c->location : '' }}"></div>
    <div class="field"><label>Property</label>
        <select name="property_id">@foreach ($props as $p)<option value="{{ $p->id }}" @selected($c && $c->property_id === $p->id)>{{ $p->name }}</option>@endforeach</select>
    </div>
    <div class="field"><label>How it is shown</label>
        <select name="kind">@foreach ($kinds as $k => $name)<option value="{{ $k }}" @selected($c && $c->kind === $k)>{{ $name }}</option>@endforeach</select>
    </div>
    <div class="field"><label>Address (http:// or https://){{ $c ? ' - leave empty to keep the saved one' : '' }}</label><input type="text" name="url" maxlength="500" placeholder="https://camera-converter.example/stream.html?src=lobby" autocomplete="off"></div>
    <div class="field"><label>Picture refresh in seconds (snapshot type only)</label><input type="number" name="refresh_seconds" min="2" max="60" value="{{ $c ? $c->refresh_seconds : 5 }}"></div>
    <div class="field"><label class="check"><input type="checkbox" name="enabled" value="1" @checked(! $c || $c->enabled)> Camera is on</label></div>
    <button class="btn btn-primary" type="submit">Save this camera</button>
</form>
