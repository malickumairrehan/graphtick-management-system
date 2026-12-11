<?php
$name = $name ?? 'date';
$label = $label ?? '';
$value = $value ?? '';
$id = $id ?? $name;
$required = !empty($required);
?>
<div class="form-group">
<?php if ($label !== ''): ?><label for="<?= e($id) ?>"><?= e($label) ?><?php if ($required): ?> <span class="text-danger">*</span><?php endif; ?></label><?php endif; ?>
    <input type="date" class="form-control" id="<?= e($id) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>"<?= $required ? ' required' : '' ?>>
</div>
