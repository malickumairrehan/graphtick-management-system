<?php
$headers = $headers ?? [];
$rows = $rows ?? [];
$empty = $empty ?? 'No records found.';
$class = $class ?? '';
?>
<div class="table-responsive">
    <table class="table table-hover mb-0 <?= e($class) ?>">
        <thead>
        <tr><?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="<?= count($headers) ?: 1 ?>"><?php component('empty-state', ['message' => $empty]); ?></td></tr>
        <?php else: foreach ($rows as $row): ?>
            <tr><?php foreach ($row as $cell): ?><td><?= $cell ?></td><?php endforeach; ?></tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
