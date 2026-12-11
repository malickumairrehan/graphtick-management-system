<div class="row">
    <div class="col-lg-4">
        <div class="gt-card mb-3">
            <div class="gt-card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h5 class="mb-0"><?= e($dept['name']) ?></h5>
                    <span class="badge badge-<?= badge_class($dept['status']) ?>"><?= e($dept['status']) ?></span>
                </div>
                <div class="text-muted small mb-2"><?= e($dept['code'] ?: 'No code') ?> · <?= e($dept['organization_name']) ?></div>
                <p><?= e($dept['description'] ?: 'No description') ?></p>
                <?php if (\App\Core\Auth::can('department.manage')): ?>
                    <a class="gt-btn gt-btn-secondary gt-btn-sm" href="<?= url('departments') ?>"><i class="fas fa-arrow-left mr-1"></i>Back</a>
                    <form method="post" action="<?= url('departments/archive') ?>" class="d-inline" data-confirm="Archive this department?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $dept['id'] ?>"><button class="gt-btn gt-btn-danger gt-btn-sm"><i class="fas fa-archive"></i> Archive</button></form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (\App\Core\Auth::can('department.manage')): ?>
            <div class="gt-card mb-3">
                <div class="gt-card-header"><h3 class="gt-card-title">Assign Member</h3></div>
                <div class="gt-card-body">
                    <form method="post" action="<?= url('departments/members') ?>"><?= csrf_field() ?>
                        <input type="hidden" name="department_id" value="<?= $dept['id'] ?>">
                        <input type="hidden" name="action" value="add">
                        <div class="form-group"><label>User</label><select class="form-control" name="user_id"><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
                        <div class="form-group"><label>Role</label><select class="form-control" name="role"><option value="member">Member</option><option value="manager">Manager</option></select></div>
                        <button class="gt-btn gt-btn-primary gt-btn-sm">Assign</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <div class="row">
            <div class="col-md-6">
                <div class="gt-card mb-3">
                    <div class="gt-card-header"><h3 class="gt-card-title">Managers</h3></div>
                    <div class="gt-card-body">
                        <?php if ($managers): ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($managers as $m): ?>
                                    <li class="d-flex align-items-center justify-content-between py-1">
                                        <?php component('avatar', ['name' => $m['full_name'], 'src' => $m['photo'] ? upload_url($m['photo']) : null, 'size' => 32]); ?>
                                        <span class="ml-2 flex-grow-1"><?= e($m['full_name']) ?></span>
                                        <?php if (\App\Core\Auth::can('department.manage')): ?><form method="post" action="<?= url('departments/members') ?>"><?= csrf_field() ?><input type="hidden" name="department_id" value="<?= $dept['id'] ?>"><input type="hidden" name="user_id" value="<?= $m['id'] ?>"><input type="hidden" name="action" value="remove"><button class="btn btn-xs btn-outline-danger"><i class="fas fa-times"></i></button></form><?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?><p class="text-muted mb-0">No managers assigned.</p><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="gt-card mb-3">
                    <div class="gt-card-header"><h3 class="gt-card-title">Members</h3></div>
                    <div class="gt-card-body">
                        <?php if ($members): ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($members as $m): ?>
                                    <li class="d-flex align-items-center justify-content-between py-1">
                                        <?php component('avatar', ['name' => $m['full_name'], 'src' => $m['photo'] ? upload_url($m['photo']) : null, 'size' => 32]); ?>
                                        <span class="ml-2 flex-grow-1"><?= e($m['full_name']) ?></span>
                                        <?php if (\App\Core\Auth::can('department.manage')): ?><form method="post" action="<?= url('departments/members') ?>"><?= csrf_field() ?><input type="hidden" name="department_id" value="<?= $dept['id'] ?>"><input type="hidden" name="user_id" value="<?= $m['id'] ?>"><input type="hidden" name="action" value="remove"><button class="btn btn-xs btn-outline-danger"><i class="fas fa-times"></i></button></form><?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?><p class="text-muted mb-0">No members.</p><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="gt-card mb-3">
            <div class="gt-card-header"><h3 class="gt-card-title">Team (People)</h3></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Name</th><th>Person ID</th><th>Role</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($people as $p): ?>
                            <tr>
                                <td><div class="d-flex align-items-center"><?php component('avatar', ['name' => $p['full_name'], 'src' => $p['photo'] ? upload_url($p['photo']) : null, 'size' => 32]); ?><span class="ml-2"><?= e($p['full_name']) ?></span></div></td>
                                <td><?= e($p['person_id']) ?></td>
                                <td><?= e($p['position_role'] ?: '—') ?></td>
                                <td><span class="badge badge-<?= badge_class($p['status']) ?>"><?= e($p['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$people): ?><tr><td colspan="4" class="text-center text-muted py-4">No people assigned.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="gt-card">
            <div class="gt-card-body">
                <h5>Projects &amp; Tasks</h5>
                <p class="text-muted mb-0">Department projects and task overview will be available with the Projects module.</p>
            </div>
        </div>
    </div>
</div>
