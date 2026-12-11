<?php
$tabs = $tabs ?? [];
$id = preg_replace('/[^A-Za-z0-9_-]/', '', $id ?? 'tabs');
?>
<div class="gt-tabs">
<?php foreach ($tabs as $i => $t): ?>
    <button type="button" class="gt-tab <?= $i === 0 ? 'active' : '' ?>" data-gt-tab="#gt-tab-<?= e($id) ?>-<?= $i ?>"><?= e($t['label'] ?? '') ?></button>
<?php endforeach; ?>
</div>
<?php foreach ($tabs as $i => $t): ?>
<div class="gt-tab-panel <?= $i === 0 ? 'active' : '' ?>" id="gt-tab-<?= e($id) ?>-<?= $i ?>"><?= $t['panel'] ?? '' ?></div>
<?php endforeach; ?>
