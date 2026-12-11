<?php extract(\App\Support\View::props($__props, ['since', 'until' => null])); ?>
<?php $seconds = seconds_between($since, $until); ?>
<span <?= $attributes->class('font-code tabular-nums') ?> <?php if (! $until): ?> data-stopwatch-since="<?= e($since->getTimestamp()) ?>" <?php endif; ?>><?= e(\App\Support\Format::clock($seconds)) ?></span>
