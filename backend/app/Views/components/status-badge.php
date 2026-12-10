<?php

$statusClasses = [
    'Open' => 'status-open',
    'In Progress' => 'status-progress',
    'Resolved' => 'status-resolved',
    'Closed' => 'status-closed',
];

$badgeClass = $statusClasses[$status] ?? 'status-default';
?>

<span class="status-badge <?= e($badgeClass) ?>">
    <?= e($status) ?>
</span>