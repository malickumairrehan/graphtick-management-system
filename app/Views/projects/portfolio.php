<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Project Portfolio</h4>
    <a class="gt-btn gt-btn-secondary" href="<?= url('projects') ?>"><i class="fas fa-list mr-2"></i>List view</a>
</div>
<?php foreach (['Urgent', 'High', 'Medium', 'Low'] as $group): ?>
    <?php $grouped = array_values(array_filter($projects, fn($p) => $p['priority'] === $group)); ?>
    <div class="mb-4">
        <h5 class="mb-2"><?= e($group) ?> <span class="badge badge-<?= badge_class($group) ?>"><?= count($grouped) ?></span></h5>
        <?php if ($grouped): ?>
            <div class="card"><div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Name</th><th>Status</th><th>Milestones</th><th>Owner</th><th>Progress</th><th>Due Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($grouped as $p): ?>
                            <tr>
                                <td><a href="<?= url('projects/show', ['id' => $p['id']]) ?>"><strong><?= e($p['name']) ?></strong></a></td>
                                <td><span class="badge badge-<?= badge_class($p['status']) ?>"><?= e($p['status']) ?></span></td>
                                <td><?= (int) $p['milestone_count'] ?></td>
                                <td><?= e($p['owner_name'] ?: '—') ?></td>
                                <td><div class="progress" style="height:8px;min-width:80px"><div class="progress-bar" style="width:<?= (int) $p['progress'] ?>%"></div></div><small><?= (int) $p['progress'] ?>%</small></td>
                                <td><?= e($p['due_date'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div>
        <?php else: ?><p class="text-muted">No projects.</p><?php endif; ?>
    </div>
<?php endforeach; ?>
