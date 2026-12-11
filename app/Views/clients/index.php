<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <form class="gt-search" style="max-width:320px" action="<?= url('clients') ?>"><span class="gt-search-icon"><i class="fas fa-search"></i></span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search clients…"></form>
    <?php if (\App\Core\Auth::can('clients.manage')): ?><a class="gt-btn gt-btn-primary" href="<?= url('clients/create') ?>"><i class="fas fa-plus mr-2"></i>Add Client</a><?php endif; ?>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Client</th><th>Company</th><th>Contact</th><th>Manager</th><th>Status</th><th class="text-right">Action</th></tr></thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                    <tr>
                        <td><a href="<?= url('clients/show', ['id' => $c['id']]) ?>"><strong><?= e($c['name']) ?></strong></a><br><small><?= e($c['client_id']) ?></small></td>
                        <td><?= e($c['company'] ?: '—') ?></td>
                        <td><?= e($c['contact_person'] ?: '—') ?><br><small><?= e($c['email'] ?: '') ?></small></td>
                        <td><?= e($c['manager_name'] ?: '—') ?></td>
                        <td><span class="badge badge-<?= badge_class($c['status']) ?>"><?= e($c['status']) ?></span></td>
                        <td class="text-right">
                            <a class="btn btn-xs btn-outline-primary" href="<?= url('clients/show', ['id' => $c['id']]) ?>" title="View"><i class="fas fa-eye"></i></a>
                            <?php if (\App\Core\Auth::can('clients.manage')): ?>
                                <a class="btn btn-xs btn-warning" href="<?= url('clients/edit', ['id' => $c['id']]) ?>" title="Edit"><i class="fas fa-edit"></i></a>
                                <?php if ($c['status'] !== 'Archived'): ?><form method="post" action="<?= url('clients/archive') ?>" class="d-inline" data-confirm="Archive this client?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-xs btn-outline-danger" title="Archive"><i class="fas fa-archive"></i></button></form><?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$clients): ?><tr><td colspan="6" class="text-center text-muted py-4">No clients yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
