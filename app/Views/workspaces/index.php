<div class="d-flex justify-content-between align-items-center mb-3">
    <div></div>
    <?php if (\App\Core\Auth::can('workspace.manage')): ?>
        <a class="gt-btn gt-btn-primary" href="<?= url('workspaces/create') ?>"><i class="fas fa-plus mr-2"></i>New Workspace</a>
    <?php endif; ?>
</div>
<div class="row">
    <?php foreach ($workspaces as $w): ?>
        <div class="col-md-6 col-lg-4">
            <div class="gt-card mb-3">
                <div class="gt-card-body">
                    <div class="d-flex align-items-center mb-2">
                        <?php if ($w['logo']): ?><img src="<?= upload_url($w['logo']) ?>" alt="" class="rounded mr-3" style="width:44px;height:44px;object-fit:contain"><?php else: ?><span class="gt-ws-mark mr-3" style="width:44px;height:44px;border-radius:10px"><?= e(strtoupper(substr($w['name'], 0, 1))) ?></span><?php endif; ?>
                        <div>
                            <div class="font-weight-bold"><?= e($w['name']) ?></div>
                            <small class="text-muted"><?= e($w['currency']) ?> · <?= e($w['timezone']) ?></small>
                        </div>
                    </div>
                    <p class="text-muted small mb-2"><?= e($w['description'] ?: 'No description') ?></p>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="badge badge-<?= badge_class($w['status']) ?>"><?= e($w['status']) ?></span>
                        <div>
                            <?php if (\App\Core\Auth::can('workspace.manage')): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= url('workspaces/edit', ['id' => $w['id']]) ?>" title="Edit"><i class="fas fa-edit"></i></a>
                            <?php endif; ?>
                            <?php if (\App\Core\Auth::role() === 'super-administrator' || \App\Core\Auth::role() === 'developer'): ?>
                                <form method="post" action="<?= url('workspaces/archive') ?>" class="d-inline" data-confirm="Archive this workspace?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $w['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Archive"><i class="fas fa-archive"></i></button></form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php if (!$workspaces): ?><?php component('empty-state', ['title' => 'No workspaces', 'message' => 'Create a workspace to get started.']); ?><?php endif; ?>
