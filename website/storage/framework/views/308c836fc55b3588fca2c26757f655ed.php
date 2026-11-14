<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'name' => null,
    'variant' => 'auto', // 'auto' | 'light' | 'dark' | 'white' | 'icon' | 'auth'
    'size' => 'h-10 w-10',
    'showText' => true,
    'textClass' => null,
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'name' => null,
    'variant' => 'auto', // 'auto' | 'light' | 'dark' | 'white' | 'icon' | 'auth'
    'size' => 'h-10 w-10',
    'showText' => true,
    'textClass' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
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
?>

<span <?php echo e($attributes->class(['inline-flex items-center gap-3'])); ?>>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($variant === 'dark' || $variant === 'white'): ?>
        <img src="<?php echo e($logoDark); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($size); ?> shrink-0 object-contain rounded-lg">
    <?php elseif($variant === 'auto' && $hasDistinctDark): ?>
        
        <img src="<?php echo e($logoLight); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($size); ?> shrink-0 object-contain rounded-lg dark:hidden">
        <img src="<?php echo e($logoDark); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($size); ?> shrink-0 object-contain rounded-lg hidden dark:block">
    <?php else: ?>
        <img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($siteName); ?>" class="<?php echo e($size); ?> shrink-0 object-contain rounded-lg">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showText): ?>
        <span class="<?php echo e($textClass); ?>"><?php echo e($siteName); ?></span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</span>
<?php /**PATH /home/dahimail.com/public_html/resources/views/components/brand-logo.blade.php ENDPATH**/ ?>