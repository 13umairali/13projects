{{-- Dahiinn P2.S3 ID-0014 LOCKED R1 --}}
@php
    $n = $f['name'];
    $v = old($n, $value ?? ((($f['default'] ?? false) && !$isEdit) ? true : null));
    $req = $f['required'] && !($f['sensitive'] && $isEdit);
@endphp
<div class="field {{ in_array($f['type'], ['textarea']) ? 'span-3' : '' }}">
    @if ($f['type'] === 'checkbox')
        <label class="check"><input type="hidden" name="{{ $n }}" value="0"><input type="checkbox" name="{{ $n }}" value="1" @checked($v)> {{ $f['label'] }}</label>
    @else
        <label for="f_{{ $n }}">{{ $f['label'] }}@if ($f['required'])<span class="muted"> *</span>@endif @if ($f['sensitive'])<span class="badge">sensitive</span>@endif</label>
        @switch($f['type'])
            @case('textarea')
                <textarea id="f_{{ $n }}" name="{{ $n }}" rows="4" maxlength="5000" @required($req)>{{ $v }}</textarea>
                @break
            @case('select')
                <select id="f_{{ $n }}" name="{{ $n }}" @required($req)>
                    <option value="">-</option>
                    @foreach ($f['options'] as $val => $lab)<option value="{{ $val }}" @selected((string) $v === (string) $val)>{{ $lab }}</option>@endforeach
                </select>
                @break
            @case('lookup')
                <select id="f_{{ $n }}" name="{{ $n }}" @required($req)>
                    <option value="">-</option>
                    @php $choices = app(\App\Services\RecordService::class)->choices($f['lookup']); @endphp
                    @if ($v !== null && $v !== '' && !isset($choices[(string) $v]))<option value="{{ $v }}" selected>{{ app(\App\Services\RecordService::class)->titleOf($f['lookup'], $v) }}</option>@endif
                    @foreach ($choices as $optId => $optTitle)<option value="{{ $optId }}" @selected((string) $v === (string) $optId)>{{ $optTitle }}</option>@endforeach
                </select>
                @break
            @case('country')
                <select id="f_{{ $n }}" name="{{ $n }}" @required($req)>
                    <option value="">-</option>
                    @foreach (\Illuminate\Support\Facades\DB::table('countries')->orderBy('name')->get(['code', 'name']) as $c)<option value="{{ $c->code }}" @selected($v === $c->code)>{{ $c->name }}</option>@endforeach
                </select>
                @break
            @case('language')
                <select id="f_{{ $n }}" name="{{ $n }}" @required($req)>
                    <option value="">-</option>
                    @foreach (\Illuminate\Support\Facades\DB::table('languages')->orderBy('sort_order')->orderBy('name')->get(['code', 'name']) as $l)<option value="{{ $l->code }}" @selected($v === $l->code)>{{ $l->name }}</option>@endforeach
                </select>
                @break
            @case('timezone')
                <select id="f_{{ $n }}" name="{{ $n }}" @required($req)>
                    <option value="">-</option>
                    @foreach (\DateTimeZone::listIdentifiers() as $z)<option value="{{ $z }}" @selected($v === $z)>{{ $z }}</option>@endforeach
                </select>
                @break
            @case('file')
                <input id="f_{{ $n }}" type="file" name="{{ $n }}" @required($req)>
                <div class="hint">Largest file: 5 MB.</div>
                @break
            @default
                @php
                    $type = match ($f['type']) {
                        'number', 'percent' => 'number', 'date' => 'date', 'time' => 'time', 'datetime' => 'datetime-local',
                        'phone' => 'tel', 'email' => 'email', default => 'text',
                    };
                    $extra = match ($f['type']) {
                        'number' => 'step="any"', 'percent' => 'step="any" min="0" max="100"', 'money' => 'inputmode="decimal"',
                        'currency' => 'maxlength="3" style="text-transform:uppercase"', default => '',
                    };
                @endphp
                <input id="f_{{ $n }}" type="{{ $type }}" name="{{ $n }}" value="{{ $v }}" {!! $extra !!} @required($req) @if ($f['sensitive']) autocomplete="off" @endif @if ($f['sensitive'] && $isEdit && !$canReveal) placeholder="{{ $masked[$n] ?? '' }} (leave blank to keep)" @endif>
        @endswitch
        @if ($f['type'] === 'money')<div class="hint">Amount in {{ $currency }}, for example 1250.50</div>@endif
        @if ($f['sensitive'] && $isEdit && $canReveal)<div class="hint">Showing this value was written to the sensitive-access log.</div>@endif
    @endif
</div>
