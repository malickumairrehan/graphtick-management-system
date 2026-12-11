<?php
$priority = $priority ?? '';
$map = [
    'High' => ['red', 'High'], 'Urgent' => ['red', 'Urgent'],
    'Medium' => ['yellow', 'Medium'], 'Low' => ['green', 'Low'], 'Normal' => ['grey', 'Normal'],
];
[$color, $label] = $map[$priority] ?? ['neutral', $priority !== '' ? $priority : '—'];
?>
<span class="gt-badge gt-badge-<?= $color ?>"><span class="gt-dot"></span><?= e($label) ?></span>
