<div
    <?php echo e($attributes
            ->merge([
                'id' => $getId(),
            ], escape: false)
            ->merge($getExtraAttributes(), escape: false)); ?>

>
    <?php echo e($getChildComponentContainer()); ?>

</div>
<?php /**PATH C:\xamppp\htdocs\appointment-system (3)\appointment-system\vendor\filament\forms\resources\views/components/group.blade.php ENDPATH**/ ?>