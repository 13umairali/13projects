<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title' => 'Friends', 'bleed' => false]));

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

foreach (array_filter((['title' => 'Friends', 'bleed' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php if (isset($component)) { $__componentOriginal2ab2cc048625081c619b6594189a5127 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ab2cc048625081c619b6594189a5127 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.inbox','data' => ['title' => $title]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.inbox'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($title)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <style>
        .inbox-friends-main .messenger { height: 100%; min-height: 0; border: 0; border-radius: 0; }
        @media (max-width: 800px) {
            .inbox-friends-main .messenger,
            .inbox-friends-main .messenger:has(.messenger-profile) { height: 100%; min-height: 0; }
        }
    </style>
    <div class="flex flex-col lg:flex-row h-full w-full overflow-hidden">
        <?php echo $__env->make('inbox._nav-rail', ['active' => 'friends'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <main class="inbox-friends-main flex-1 min-w-0 min-h-0 <?php echo e($bleed ? 'overflow-hidden' : 'overflow-y-auto p-4 md:p-6'); ?>">
            <?php echo e($slot); ?>

        </main>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ab2cc048625081c619b6594189a5127)): ?>
<?php $attributes = $__attributesOriginal2ab2cc048625081c619b6594189a5127; ?>
<?php unset($__attributesOriginal2ab2cc048625081c619b6594189a5127); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ab2cc048625081c619b6594189a5127)): ?>
<?php $component = $__componentOriginal2ab2cc048625081c619b6594189a5127; ?>
<?php unset($__componentOriginal2ab2cc048625081c619b6594189a5127); ?>
<?php endif; ?>
<?php /**PATH /home/dahimail.com/public_html/resources/views/components/layouts/inbox-friends.blade.php ENDPATH**/ ?>