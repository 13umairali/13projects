@php
    $isEnabled = \App\Models\SystemSetting::get($enabled_key, 'false') === 'true';
@endphp

<div class="space-y-4" x-data="{ enabled: {{ $isEnabled ? 'true' : 'false' }} }">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-ink">{{ $title }}</h3>
            @if(!empty($help))
                <p class="text-xs text-muted mt-0.5">{!! $help !!}</p>
            @endif
        </div>
        <label class="relative inline-flex items-center cursor-pointer shrink-0">
            <input type="hidden" name="{{ $enabled_key }}" value="false">
            <input type="checkbox" name="{{ $enabled_key }}" value="true" x-model="enabled" class="sr-only peer">
            <div class="w-11 h-6 bg-gray-300 dark:bg-slate-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-brand/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand"></div>
        </label>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-{{ min(count($fields), 3) }} gap-4" x-show="enabled" x-transition>
        @foreach($fields as $field)
            @php
                $val = \App\Models\SystemSetting::get($field['name'], '');
                $isSecret = ($field['type'] ?? 'text') === 'password';
            @endphp
            <div>
                <label class="settings-label">{{ $field['label'] }}</label>
                <input type="{{ $field['type'] ?? 'text' }}"
                       name="{{ $field['name'] }}"
                       value="{{ $isSecret ? '' : $val }}"
                       placeholder="{{ $isSecret && $val ? '••••••••••••' : ($field['placeholder'] ?? '') }}"
                       class="settings-input font-mono text-xs">
                @if($isSecret && $val)
                    <p class="settings-hint">{{ __('Secret saved. Leave blank to keep current.') }}</p>
                @endif
            </div>
        @endforeach
    </div>
</div>
