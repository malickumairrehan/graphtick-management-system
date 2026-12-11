<div class="row">
    <div class="col-lg-8">
        <div class="gt-card">
            <form method="post" action="<?= url($workspace ? 'workspaces/update' : 'workspaces/store') ?>" enctype="multipart/form-data"><?= csrf_field() ?>
                <?php if ($workspace): ?><input type="hidden" name="id" value="<?= $workspace['id'] ?>"><?php endif; ?>
                <div class="gt-card-body">
                    <div class="form-row">
                        <div class="form-group col-md-8"><label class="required">Workspace Name</label><input class="form-control" name="name" value="<?= e($workspace['name'] ?? old('name')) ?>" required></div>
                        <div class="form-group col-md-4"><label>Code</label><input class="form-control" name="code" value="<?= e($workspace['code'] ?? old('code')) ?>"></div>
                    </div>
                    <div class="form-group"><label>Description</label><textarea class="form-control" name="description" rows="2"><?= e($workspace['description'] ?? old('description')) ?></textarea></div>
                    <div class="form-row">
                        <div class="form-group col-md-4"><label>Owner</label>
                            <select class="form-control" name="owner_id"><option value="">—</option><?php foreach ($owners as $o): ?><option value="<?= $o['id'] ?>" <?= ($workspace['owner_id'] ?? '') == $o['id'] ? 'selected' : '' ?>><?= e($o['full_name']) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="form-group col-md-4"><label>Time Zone</label>
                            <select class="form-control" name="timezone"><?php foreach ($timezones as $tz): ?><option value="<?= e($tz) ?>" <?= ($workspace['timezone'] ?? 'UTC') === $tz ? 'selected' : '' ?>><?= e($tz) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="form-group col-md-4"><label>Default Currency</label><input class="form-control" name="currency" value="<?= e($workspace['currency'] ?? 'USD') ?>" maxlength="12"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Status</label>
                            <select class="form-control" name="status"><option>Active</option><option <?= ($workspace['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select>
                        </div>
                        <div class="form-group col-md-6"><label>Logo</label><input type="file" class="form-control-file" name="logo" accept="image/png,image/jpeg,image/webp"></div>
                    </div>
                    <div class="form-group"><label>Default Working Days</label>
                        <div class="d-flex flex-wrap">
                            <?php $days = json_decode($workspace['working_days'] ?? '[]', true) ?: []; foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day): ?>
                                <label class="mr-3 mb-2"><input type="checkbox" name="working_days[]" value="<?= $day ?>" <?= in_array($day, $days, true) ? 'checked' : '' ?>> <?= e(ucfirst($day)) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="gt-card-footer">
                    <button class="gt-btn gt-btn-primary">Save Workspace</button>
                    <a class="gt-btn gt-btn-ghost" href="<?= url('workspaces') ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
