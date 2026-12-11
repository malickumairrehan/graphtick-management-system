<div class="row">
    <div class="col-lg-8">
        <div class="gt-card">
            <form method="post" action="<?= url($client ? 'clients/update' : 'clients/store') ?>" enctype="multipart/form-data"><?= csrf_field() ?>
                <?php if ($client): ?><input type="hidden" name="id" value="<?= $client['id'] ?>"><?php endif; ?>
                <div class="gt-card-body">
                    <?php if ($workspaces): ?>
                        <div class="form-group"><label class="required">Workspace</label><select class="form-control" name="organization_id" required><option value="">Select…</option><?php foreach ($workspaces as $w): ?><option value="<?= $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
                    <?php endif; ?>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label class="required">Client Name</label><input class="form-control" name="name" value="<?= e($client['name'] ?? old('name')) ?>" required></div>
                        <div class="form-group col-md-6"><label>Company</label><input class="form-control" name="company" value="<?= e($client['company'] ?? old('company')) ?>"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Email</label><input type="email" class="form-control" name="email" value="<?= e($client['email'] ?? old('email')) ?>"></div>
                        <div class="form-group col-md-6"><label>Phone</label><input class="form-control" name="phone" value="<?= e($client['phone'] ?? old('phone')) ?>"></div>
                    </div>
                    <div class="form-group"><label>Address</label><input class="form-control" name="address" value="<?= e($client['address'] ?? old('address')) ?>"></div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Country</label><input class="form-control" name="country" value="<?= e($client['country'] ?? old('country')) ?>"></div>
                        <div class="form-group col-md-6"><label>Contact Person</label><input class="form-control" name="contact_person" value="<?= e($client['contact_person'] ?? old('contact_person')) ?>"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Account Manager</label><select class="form-control" name="account_manager_id"><option value="">—</option><?php foreach ($managers as $m): ?><option value="<?= $m['id'] ?>" <?= ($client['account_manager_id'] ?? '') == $m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
                        <div class="form-group col-md-6"><label>Status</label><select class="form-control" name="status"><option>Active</option><option <?= ($client['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
                    </div>
                    <div class="form-group"><label>Notes</label><textarea class="form-control" name="notes" rows="3"><?= e($client['notes'] ?? old('notes')) ?></textarea></div>
                    <div class="form-group"><label>Client Logo</label><input type="file" class="form-control-file" name="logo" accept="image/png,image/jpeg,image/webp"></div>
                </div>
                <div class="gt-card-footer"><button class="gt-btn gt-btn-primary">Save Client</button><a class="gt-btn gt-btn-ghost" href="<?= url('clients') ?>">Cancel</a></div>
            </form>
        </div>
    </div>
</div>
