@props([
    'name' => null,
    'variant' => 'auto', // 'auto' | 'light' | 'dark' | 'white' | 'icon' | 'auth'
    'size' => 'h-10 w-10',
    'showText' => true,
    'textClass' => null,
])

@php
    $siteName = $name ?? \App\Models\SystemSetting::get('site_name', config('app.name', 'Dahimail'));
    $logoUrl = \App\Support\BrandLogo::url($variant === 'white' ? 'dark' : $variant);
    $logoLight = \App\Support\BrandLogo::url('light');
    $logoDark = \App\Support\BrandLogo::url('dark');
    $hasDistinctDark = \App\Support\BrandLogo::hasCustom('logo_dark');

    // Default text color based on background variant
    if ($textClass === null) {
        $textClass = match ($variant) {
            'dark', 'white' => 'text-xl font-bold leading-none text-white',
            'light' => 'text-xl font-semibold leading-none text-ink',
            default => 'text-xl font-semibold leading-none text-ink dark:text-white',
        };
    }
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-3']) }}>
    @if($variant === 'dark' || $variant === 'white')
        <img src="{{ $logoDark }}" alt="{{ $siteName }}" class="{{ $size }} shrink-0 object-contain rounded-lg">
    @elseif($variant === 'auto' && $hasDistinctDark)
        {{-- Automatically adapts between light and dark backgrounds --}}
        <img src="{{ $logoLight }}" alt="{{ $siteName }}" class="{{ $size }} shrink-0 object-contain rounded-lg dark:hidden">
        <img src="{{ $logoDark }}" alt="{{ $siteName }}" class="{{ $size }} shrink-0 object-contain rounded-lg hidden dark:block">
    @else
        <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="{{ $size }} shrink-0 object-contain rounded-lg">
    @endif

    @if($showText)
        <span class="{{ $textClass }}">{{ $siteName }}</span>
    @endif
</span>
