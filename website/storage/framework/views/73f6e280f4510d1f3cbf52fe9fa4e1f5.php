<?php
    $fieldId = 'toggle_' . Str::slug($name);
    $currentVal = filter_var($value ?? false, FILTER_VALIDATE_BOOLEAN);
    $colorClass = match($color ?? 'brand') {
        'green', 'success' => 'peer-checked:bg-success peer-focus:ring-success/20',
        'blue', 'brand' => 'peer-checked:bg-brand peer-focus:ring-brand/20',
        'indigo' => 'peer-checked:bg-indigo-600 peer-focus:ring-indigo-500/20',
        'violet', 'purple' => 'peer-checked:bg-purple-600 peer-focus:ring-purple-500/20',
        'red', 'danger' => 'peer-checked:bg-danger peer-focus:ring-danger/20',
        default => 'peer-checked:bg-brand peer-focus:ring-brand/20',
    };
    $iconBg = match($color ?? 'brand') {
        'green', 'success' => 'bg-success/15 text-success',
        'blue', 'brand' => 'bg-brand/15 text-brand',
        'indigo' => 'bg-indigo-500/15 text-indigo-500',
        'violet', 'purple' => 'bg-purple-500/15 text-purple-500',
        'red', 'danger' => 'bg-danger/15 text-danger',
        default => 'bg-brand/15 text-brand',
    };
?>

<div class="flex items-center justify-between p-4 rounded-xl border border-border bg-surface/50 transition hover:bg-surface/80" x-data="{ enabled: <?php echo e($currentVal ? 'true' : 'false'); ?> }">
    <div class="flex items-center gap-3.5 pr-4">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($icon)): ?>
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition" :class="enabled ? '<?php echo e($iconBg); ?>' : 'bg-muted/10 text-muted'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?php echo e($icon); ?>"/>
                </svg>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <div>
            <label for="<?php echo e($fieldId); ?>" class="text-sm font-bold text-ink cursor-pointer select-none"><?php echo e($label); ?></label>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($description)): ?>
                <p class="text-xs text-muted mt-0.5 leading-relaxed"><?php echo e($description); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>
    <label class="relative inline-flex items-center cursor-pointer shrink-0">
        <input type="hidden" name="<?php echo e($name); ?>" value="false">
        <input type="checkbox" id="<?php echo e($fieldId); ?>" name="<?php echo e($name); ?>" value="true" x-model="enabled" class="sr-only peer">
        <div class="w-11 h-6 bg-gray-300 dark:bg-slate-700 peer-focus:outline-none peer-focus:ring-4 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all <?php echo e($colorClass); ?>"></div>
    </label>
</div>
<?php /**PATH /home/dahimail.com/public_html/resources/views/admin/settings/_toggle.blade.php ENDPATH**/ ?>