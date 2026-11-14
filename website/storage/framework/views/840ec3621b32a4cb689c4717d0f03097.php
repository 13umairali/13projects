<?php if (isset($component)) { $__componentOriginal84f310a9b6e0d3b313f547f2874159d9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal84f310a9b6e0d3b313f547f2874159d9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.inbox-friends','data' => ['title' => __('Friends')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.inbox-friends'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Friends'))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div class="max-w-4xl mx-auto space-y-4">
        <nav class="flex justify-between gap-4"><a class="btn-secondary" href="<?php echo e(url('/friends')); ?>">← <?php echo e(__('Chats')); ?></a><a class="btn-secondary" href="<?php echo e(url('/people/calls')); ?>"><?php echo e(__('Call history')); ?></a></nav>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('friends.friends-hub', []);

$__keyOuter = $__key ?? null;

$__key = null;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-2202741066-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal84f310a9b6e0d3b313f547f2874159d9)): ?>
<?php $attributes = $__attributesOriginal84f310a9b6e0d3b313f547f2874159d9; ?>
<?php unset($__attributesOriginal84f310a9b6e0d3b313f547f2874159d9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal84f310a9b6e0d3b313f547f2874159d9)): ?>
<?php $component = $__componentOriginal84f310a9b6e0d3b313f547f2874159d9; ?>
<?php unset($__componentOriginal84f310a9b6e0d3b313f547f2874159d9); ?>
<?php endif; ?>
<?php /**PATH /home/dahimail.com/public_html/resources/views/friends/people.blade.php ENDPATH**/ ?>