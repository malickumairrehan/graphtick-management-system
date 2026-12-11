<?php
$name = $name ?? 'q';
$placeholder = $placeholder ?? 'Search';
$value = $value ?? '';
$action = $action ?? '';
$method = strtolower($method ?? 'get') === 'post' ? 'post' : 'get';
$class = $class ?? '';
?>
<form class="gt-search <?= e($class) ?>" action="<?= e($action) ?>" method="<?= e($method) ?>">
    <span class="gt-search-icon"><i class="fas fa-search"></i></span>
    <input type="search" name="<?= e($name) ?>" value="<?= e($value) ?>" placeholder="<?= e($placeholder) ?>" aria-label="<?= e($placeholder) ?>">
</form>
