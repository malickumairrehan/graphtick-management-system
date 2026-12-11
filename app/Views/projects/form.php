<div class="row">
    <div class="col-lg-8">
        <div class="gt-card">
            <form method="post" action="<?= url($project ? 'projects/update' : 'projects/store') ?>"><?= csrf_field() ?>
                <?php if ($project): ?><input type="hidden" name="id" value="<?= $project['id'] ?>"><?php endif; ?>
                <div class="gt-card-body">
                    <?php if ($workspaces): ?>
                        <div class="form-group"><label class="required">Workspace</label><select class="form-control" name="organization_id" required><option value="">Select…</option><?php foreach ($workspaces as $w): ?><option value="<?= $w['id'] ?>" <?= ($project['organization_id'] ?? '') == $w['id'] ? 'selected' : '' ?>><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
                    <?php endif; ?>
                    <div class="form-group"><label class="required">Project Name</label><input class="form-control" name="name" value="<?= e($project['name'] ?? old('name')) ?>" required></div>
                    <div class="form-group"><label>Description</label><textarea class="form-control" name="description" rows="3"><?= e($project['description'] ?? old('description')) ?></textarea></div>
                    <div class="form-row">
                        <div class="form-group col-md-4"><label>Department</label><select class="form-control" name="department_id"><option value="">—</option><?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>" <?= ($project['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="form-group col-md-4"><label>Client</label><select class="form-control" name="client_id"><option value="">—</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>" <?= ($project['client_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="form-group col-md-4"><label>Owner</label><select class="form-control" name="owner_id"><option value="">—</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= ($project['owner_id'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-3"><label>Status</label><select class="form-control" name="status"><?php foreach (['Not Started','On Track','At Risk','On Hold','Completed','Cancelled'] as $s): ?><option <?= ($project['status'] ?? 'Not Started') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
                        <div class="form-group col-md-3"><label>Priority</label><select class="form-control" name="priority"><?php foreach (['Low','Medium','High','Urgent'] as $s): ?><option <?= ($project['priority'] ?? 'Medium') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
                        <div class="form-group col-md-3"><label>Visibility</label><select class="form-control" name="visibility"><?php foreach (['Public','Private','Client'] as $s): ?><option <?= ($project['visibility'] ?? 'Public') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
                        <div class="form-group col-md-3"><label>Color</label><input type="color" class="form-control" name="color" value="<?= e($project['color'] ?? '#2e6be6') ?>" style="padding:2px;height:38px"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Start Date</label><input type="date" class="form-control" name="start_date" value="<?= e($project['start_date'] ?? old('start_date')) ?>"></div>
                        <div class="form-group col-md-6"><label>Due Date</label><input type="date" class="form-control" name="due_date" value="<?= e($project['due_date'] ?? old('due_date')) ?>"></div>
                    </div>
                </div>
                <div class="gt-card-footer"><button class="gt-btn gt-btn-primary">Save Project</button><a class="gt-btn gt-btn-ghost" href="<?= url('projects') ?>">Cancel</a></div>
            </form>
        </div>
    </div>
</div>
