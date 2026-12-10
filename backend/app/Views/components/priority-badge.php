<?php

$priorityClasses = [
    'Low' => 'priority-low',
    'Medium' => 'priority-medium',
    'High' => 'priority-high',
    'Urgent' => 'priority-urgent',
];

$priorityClass = $priorityClasses[$priority] ?? 'priority-medium';
?>

<span class="priority-badge <?= e($priorityClass) ?>">
    <?= e($priority) ?>
</span>