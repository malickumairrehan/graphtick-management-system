<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <form class="gt-search" style="max-width:300px" action="<?= url('projects') ?>"><span class="gt-search-icon"><i class="fas fa-search"></i></span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search projects…"></form>
    <div class="d-flex gap-2">
        <a class="gt-btn gt-btn-secondary" href="<?= url('projects/portfolio') ?>"><i class="fas fa-chart-pie mr-2"></i>Portfolio</a>
        <?php if (\App\Core\Auth::can('projects.manage')): ?><a class="gt-btn gt-btn-primary" href="<?= url('projects/create') ?>"><i class="fas fa-plus mr-2"></i>New Project</a><?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Project</th><th>Client</th><th>Department</th><th>Owner</th><th>Status</th><th>Priority</th><th>Progress</th><th>Due</th><th class="text-right">Action</th></tr></thead>
            <tbody>
                <?php foreach ($projects as $p): ?>
                    <tr>
                        <td><a href="<?= url('projects/show', ['id' => $p['id']]) ?>"><strong><?= e($p['name']) ?></strong></a><br><small><?= e($p['project_id']) ?></small></td>
                        <td><?= e($p['client_name'] ?: '—') ?></td>
                        <td><?= e($p['department_name'] ?: '—') ?></td>
                        <td><?= e($p['owner_name'] ?: '—') ?></td>
                        <td><span class="badge badge-<?= badge_class($p['status']) ?>"><?= e($p['status']) ?></span></td>
                        <td><?php component('priority-badge', ['priority' => $p['priority']]); ?></td>
                        <td><div class="progress" style="height:8px;min-width:80px"><div class="progress-bar" style="width:<?= (int) $p['progress'] ?>%"></div></div><small><?= (int) $p['progress'] ?>%</small></td>
                        <td><?= e($p['due_date'] ?: '—') ?></td>
                        <td class="text-right">
                            <a class="btn btn-xs btn-outline-primary" href="<?= url('projects/show', ['id' => $p['id']]) ?>" title="View"><i class="fas fa-eye"></i></a>
                            <?php if (\App\Core\Auth::can('projects.manage')): ?>
                                <a class="btn btn-xs btn-warning" href="<?= url('projects/edit', ['id' => $p['id']]) ?>" title="Edit"><i class="fas fa-edit"></i></a>
                                <form method="post" action="<?= url('projects/duplicate') ?>" class="d-inline" data-confirm="Duplicate this project?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-xs btn-info" title="Duplicate"><i class="fas fa-copy"></i></button></form>
                                <form method="post" action="<?= url('projects/archive') ?>" class="d-inline" data-confirm="Archive this project?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-xs btn-outline-danger" title="Archive"><i class="fas fa-archive"></i></button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$projects): ?><tr><td colspan="9" class="text-center text-muted py-4">No projects yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
