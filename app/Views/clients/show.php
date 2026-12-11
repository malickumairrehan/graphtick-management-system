<div class="row">
    <div class="col-lg-4">
        <div class="gt-card mb-3">
            <div class="gt-card-body">
                <div class="d-flex align-items-center mb-2">
                    <?php if ($client['logo']): ?><img src="<?= upload_url($client['logo']) ?>" class="rounded mr-3" style="width:52px;height:52px;object-fit:contain"><?php else: ?><span class="gt-ws-mark mr-3" style="width:52px;height:52px;border-radius:12px"><?= e(strtoupper(substr($client['name'], 0, 1))) ?></span><?php endif; ?>
                    <div><h5 class="mb-0"><?= e($client['name']) ?></h5><small class="text-muted"><?= e($client['client_id']) ?></small></div>
                </div>
                <div class="mb-2"><span class="badge badge-<?= badge_class($client['status']) ?>"><?= e($client['status']) ?></span></div>
                <ul class="list-unstyled small mb-2">
                    <li><strong>Company:</strong> <?= e($client['company'] ?: '—') ?></li>
                    <li><strong>Email:</strong> <?= e($client['email'] ?: '—') ?></li>
                    <li><strong>Phone:</strong> <?= e($client['phone'] ?: '—') ?></li>
                    <li><strong>Country:</strong> <?= e($client['country'] ?: '—') ?></li>
                    <li><strong>Manager:</strong> <?= e($client['manager_name'] ?: '—') ?></li>
                </ul>
                <p class="small text-muted"><?= e($client['notes'] ?: 'No notes') ?></p>
                <?php if (\App\Core\Auth::can('clients.manage')): ?><a class="gt-btn gt-btn-secondary gt-btn-sm" href="<?= url('clients/edit', ['id' => $client['id']]) ?>"><i class="fas fa-edit"></i> Edit</a><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="gt-card mb-3">
            <div class="gt-card-header"><h3 class="gt-card-title">Client Projects</h3></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Project</th><th>Status</th><th>Due</th></tr></thead>
                    <tbody>
                        <?php foreach ($projects as $p): ?><tr><td><a href="<?= url('projects/show', ['id' => $p['id']]) ?>"><?= e($p['name']) ?></a></td><td><span class="badge badge-<?= badge_class($p['status']) ?>"><?= e($p['status']) ?></span></td><td><?= e($p['due_date'] ?: '—') ?></td></tr><?php endforeach; ?>
                        <?php if (!$projects): ?><tr><td colspan="3" class="text-center text-muted py-4">No projects yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="gt-card">
            <div class="gt-card-header"><h3 class="gt-card-title">Recent Activity</h3></div>
            <div class="gt-card-body">
                <ul class="list-unstyled mb-0">
                    <?php foreach ($activity as $a): ?><li class="py-1 border-bottom"><i class="fas fa-circle text-muted mr-2" style="font-size:.4rem"></i><?= e($a['action']) ?> <small class="text-muted">· <?= e($a['full_name'] ?: 'System') ?> · <?= e(date('d M h:i A', strtotime($a['created_at']))) ?></small></li><?php endforeach; ?>
                    <?php if (!$activity): ?><li class="text-muted">No activity yet.</li><?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
