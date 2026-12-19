{{-- Dahiinn P11.S5 ID-0050 LOCKED R1 --}}
{{-- Dahiinn P11.S5 ID-0019 LOCKED R1: the form for one phone line (owners) --}}
<form method="POST" action="{{ route('agent.phone.line') }}" style="margin-top:10px">
    @csrf
    @if ($l)<input type="hidden" name="id" value="{{ $l->id }}">@endif
    <div class="field"><label>Label (for your own use)</label><input type="text" name="label" maxlength="60" value="{{ $l ? $l->label : '' }}"></div>
    <div class="field"><label>Phone number (the Twilio number, with + and country code)</label><input type="text" name="number" maxlength="25" value="{{ $l ? $l->number : '' }}" placeholder="+15551234567"></div>
    <div class="field"><label>Property</label>
        <select name="property_id"><option value="">All properties</option>
            @foreach ($props as $p)<option value="{{ $p->id }}" @selected($l && $l->property_id === $p->id)>{{ $p->name }}</option>@endforeach
        </select>
    </div>
    <div class="field"><label>Put callers through to (a person's number, optional)</label><input type="text" name="handover_number" maxlength="25" value="{{ $l ? $l->handover_number : '' }}" placeholder="+15557654321"></div>
    <div class="field"><label>First sentence of the greeting (optional; the notice that it is an automated assistant is always added)</label><input type="text" name="greeting" maxlength="300" value="{{ $l ? $l->greeting : '' }}"></div>
    <div class="field"><label>Language</label>
        <select name="language">@foreach ($langs as $k => $name)<option value="{{ $k }}" @selected($l && $l->language === $k)>{{ $name }}</option>@endforeach</select>
    </div>
    <div class="field"><label>Calls allowed per month</label><input type="number" name="monthly_call_limit" min="1" max="5000" value="{{ $l ? $l->monthly_call_limit : 200 }}"></div>
    <div class="field"><label>Keep what was said for (days)</label><input type="number" name="retention_days" min="1" max="365" value="{{ $l ? $l->retention_days : 30 }}"></div>
    <div class="field"><label class="check"><input type="checkbox" name="enabled" value="1" @checked($l && $l->enabled)> Answer calls on this line</label></div>
    <button class="btn btn-primary" type="submit">Save this line</button>
</form>
