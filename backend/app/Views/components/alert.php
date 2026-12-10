<?php

$alertTypes = [
    'success' => [
        'class' => 'alert-success',
        'icon' => 'bi-check-circle',
    ],
    'danger' => [
        'class' => 'alert-danger',
        'icon' => 'bi-exclamation-triangle',
    ],
    'warning' => [
        'class' => 'alert-warning',
        'icon' => 'bi-exclamation-circle',
    ],
    'info' => [
        'class' => 'alert-info',
        'icon' => 'bi-info-circle',
    ],
];

$alert = $alertTypes[$type ?? 'info'] ?? $alertTypes['info'];
?>

<div
    class="alert <?= e($alert['class']) ?> d-flex align-items-start gap-2"
    role="alert"
>
    <i class="bi <?= e($alert['icon']) ?> mt-1" aria-hidden="true"></i>
    <div><?= e($message ?? '') ?></div>
</div>