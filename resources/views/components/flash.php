<?php if (session('status')): ?>
    <div class="notice-success flex items-start gap-sm" role="status">
        <?= icon('check_circle', false, 'mt-[2px] h-5 w-5') ?>
        <p><?= e(session('status')) ?></p>
    </div>
<?php endif; ?>
<?php if (session('error')): ?>
    <div class="notice-error flex items-start gap-sm" role="alert">
        <?= icon('error', false, 'mt-[2px] h-5 w-5') ?>
        <p><?= e(session('error')) ?></p>
    </div>
<?php endif; ?>
