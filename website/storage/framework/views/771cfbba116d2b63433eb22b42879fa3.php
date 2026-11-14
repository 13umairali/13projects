<?php if (isset($component)) { $__componentOriginal84f310a9b6e0d3b313f547f2874159d9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal84f310a9b6e0d3b313f547f2874159d9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.inbox-friends','data' => ['title' => __('Friends & chats'),'bleed' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.inbox-friends'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Friends & chats')),'bleed' => true]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <?php if (isset($component)) { $__componentOriginalb8f3412e81216ee46c67af92ce4627c8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb8f3412e81216ee46c67af92ce4627c8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.friends.workspace','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('friends.workspace'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <div class="messenger-empty">
            <?php if (isset($component)) { $__componentOriginal2b612bcbad651c78da47ba0e8d4b3729 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2b612bcbad651c78da47ba0e8d4b3729 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.action-icon','data' => ['name' => 'chat']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('action-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'chat']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2b612bcbad651c78da47ba0e8d4b3729)): ?>
<?php $attributes = $__attributesOriginal2b612bcbad651c78da47ba0e8d4b3729; ?>
<?php unset($__attributesOriginal2b612bcbad651c78da47ba0e8d4b3729); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2b612bcbad651c78da47ba0e8d4b3729)): ?>
<?php $component = $__componentOriginal2b612bcbad651c78da47ba0e8d4b3729; ?>
<?php unset($__componentOriginal2b612bcbad651c78da47ba0e8d4b3729); ?>
<?php endif; ?>
            <h1 class="text-2xl font-semibold"><?php echo e(__('Select a conversation')); ?></h1>
            <p class="text-muted"><?php echo e(__('Choose a chat on the left, or select New chat to message a friend.')); ?></p>
        </div>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb8f3412e81216ee46c67af92ce4627c8)): ?>
<?php $attributes = $__attributesOriginalb8f3412e81216ee46c67af92ce4627c8; ?>
<?php unset($__attributesOriginalb8f3412e81216ee46c67af92ce4627c8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb8f3412e81216ee46c67af92ce4627c8)): ?>
<?php $component = $__componentOriginalb8f3412e81216ee46c67af92ce4627c8; ?>
<?php unset($__componentOriginalb8f3412e81216ee46c67af92ce4627c8); ?>
<?php endif; ?>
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
<?php /**PATH /home/dahimail.com/public_html/resources/views/friends/index.blade.php ENDPATH**/ ?>