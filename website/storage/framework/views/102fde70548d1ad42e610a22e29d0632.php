<?php
    $isEnabled = \App\Models\SystemSetting::get($enabled_key, 'false') === 'true';
?>

<div class="space-y-4" x-data="{ enabled: <?php echo e($isEnabled ? 'true' : 'false'); ?> }">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-ink"><?php echo e($title); ?></h3>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($help)): ?>
                <p class="text-xs text-muted mt-0.5"><?php echo $help; ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <label class="relative inline-flex items-center cursor-pointer shrink-0">
            <input type="hidden" name="<?php echo e($enabled_key); ?>" value="false">
            <input type="checkbox" name="<?php echo e($enabled_key); ?>" value="true" x-model="enabled" class="sr-only peer">
            <div class="w-11 h-6 bg-gray-300 dark:bg-slate-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-brand/20 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand"></div>
        </label>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-<?php echo e(min(count($fields), 3)); ?> gap-4" x-show="enabled" x-transition>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
            <?php
                $val = \App\Models\SystemSetting::get($field['name'], '');
                $isSecret = ($field['type'] ?? 'text') === 'password';
            ?>
            <div>
                <label class="settings-label"><?php echo e($field['label']); ?></label>
                <input type="<?php echo e($field['type'] ?? 'text'); ?>"
                       name="<?php echo e($field['name']); ?>"
                       value="<?php echo e($isSecret ? '' : $val); ?>"
                       placeholder="<?php echo e($isSecret && $val ? '••••••••••••' : ($field['placeholder'] ?? '')); ?>"
                       class="settings-input font-mono text-xs">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isSecret && $val): ?>
                    <p class="settings-hint"><?php echo e(__('Secret saved. Leave blank to keep current.')); ?></p>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </div>
</div>
<?php /**PATH /home/dahimail.com/public_html/resources/views/admin/settings/_integration.blade.php ENDPATH**/ ?>