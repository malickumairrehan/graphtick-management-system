<?php
$taskGroups = ['To Do' => [], 'In Progress' => [], 'In Review' => [], 'Approved' => [], 'Complete' => []];
foreach ($tasks as $t) { $taskGroups[$t['status']][] = $t; }
?>
<div class="gt-card mb-3">
    <div class="gt-card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <h2 class="mb-0" style="font-size:1.3rem"><?= e($project['name']) ?></h2>
                    <?php component('status-badge', ['status' => $project['status']]); ?>
                    <?php component('priority-badge', ['priority' => $project['priority']]); ?>
                    <span class="badge badge-secondary"><?= e($project['visibility']) ?></span>
                </div>
                <small class="text-muted"><?= e($project['project_id']) ?> · <?= e($project['client_name'] ?: 'No client') ?> · <?= e($project['department_name'] ?: 'No department') ?></small>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="gt-btn gt-btn-secondary gt-btn-sm" href="<?= url('projects') ?>"><i class="fas fa-arrow-left mr-1"></i>Back</a>
                <?php if (\App\Core\Auth::can('projects.manage')): ?>
                    <a class="gt-btn gt-btn-secondary gt-btn-sm" href="<?= url('projects/edit', ['id' => $project['id']]) ?>"><i class="fas fa-edit"></i> Edit</a>
                    <form method="post" action="<?= url('projects/duplicate') ?>" class="d-inline" data-confirm="Duplicate this project?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $project['id'] ?>"><button class="gt-btn gt-btn-secondary gt-btn-sm"><i class="fas fa-copy"></i> Duplicate</button></form>
                    <form method="post" action="<?= url('projects/archive') ?>" class="d-inline" data-confirm="Archive this project?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $project['id'] ?>"><button class="gt-btn gt-btn-danger gt-btn-sm"><i class="fas fa-archive"></i> Archive</button></form>
                <?php endif; ?>
            </div>
        </div>
        <div class="mt-3 d-flex align-items-center">
            <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar" style="width:<?= (int) $project['progress'] ?>%"></div></div>
            <span class="ml-2 small"><?= (int) $project['progress'] ?>%</span>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header p-2">
        <ul class="nav nav-pills">
            <li class="nav-item"><a class="nav-link active" href="#overview" data-toggle="tab">Overview</a></li>
            <li class="nav-item"><a class="nav-link" href="#board" data-toggle="tab">Board</a></li>
            <li class="nav-item"><a class="nav-link" href="#timeline" data-toggle="tab">Timeline</a></li>
            <li class="nav-item"><a class="nav-link" href="#files" data-toggle="tab">Files</a></li>
            <li class="nav-item"><a class="nav-link" href="#activity" data-toggle="tab">Activity</a></li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content">
            <div class="tab-pane active" id="overview">
                <p><?= e($project['description'] ?: 'No description') ?></p>
                <div class="row">
                    <div class="col-md-6">
                        <h5>Team</h5>
                        <ul class="list-unstyled">
                            <?php if ($project['owner_name']): ?><li class="py-1"><i class="fas fa-crown text-warning mr-2"></i><?= e($project['owner_name']) ?> <span class="badge badge-secondary">Owner</span></li><?php endif; ?>
                            <?php foreach ($team as $m): ?><li class="py-1 d-flex align-items-center justify-content-between"><?php component('avatar', ['name' => $m['full_name'], 'src' => $m['photo'] ? upload_url($m['photo']) : null, 'size' => 30]); ?><span class="ml-2 flex-grow-1"><?= e($m['full_name']) ?> <span class="badge badge-secondary"><?= e($m['role']) ?></span></span><?php if (\App\Core\Auth::can('projects.manage')): ?><form method="post" action="<?= url('projects/members') ?>"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $project['id'] ?>"><input type="hidden" name="user_id" value="<?= $m['id'] ?>"><input type="hidden" name="action" value="remove"><button class="btn btn-xs btn-outline-danger"><i class="fas fa-times"></i></button></form><?php endif; ?></li><?php endforeach; ?>
                        </ul>
                        <?php if (\App\Core\Auth::can('projects.manage')): ?>
                            <form method="post" action="<?= url('projects/members') ?>" class="form-inline mt-2"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $project['id'] ?>"><input type="hidden" name="action" value="add"><select class="form-control form-control-sm mr-1" name="user_id"><?php foreach ($members as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select><select class="form-control form-control-sm mr-1" name="role"><option value="member">Member</option><option value="viewer">Viewer</option></select><button class="btn btn-sm btn-primary">Add</button></form>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <h5>Details</h5>
                        <ul class="list-unstyled small">
                            <li><strong>Start:</strong> <?= e($project['start_date'] ?: '—') ?></li>
                            <li><strong>Due:</strong> <?= e($project['due_date'] ?: '—') ?></li>
                            <li><strong>Owner:</strong> <?= e($project['owner_name'] ?: '—') ?></li>
                        </ul>
                        <h5 class="mt-3">Milestones</h5>
                        <ul class="list-unstyled">
                            <?php foreach ($milestones as $m): ?><li class="py-1 d-flex align-items-center justify-content-between"><i class="fas fa-flag mr-2 text-muted"></i><?= e($m['name']) ?><?php if ($m['due_date']): ?> <small class="text-muted">· <?= e($m['due_date']) ?></small><?php endif; ?><?php if (\App\Core\Auth::can('projects.manage')): ?><form method="post" action="<?= url('projects/milestones/delete') ?>"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $project['id'] ?>"><input type="hidden" name="milestone_id" value="<?= $m['id'] ?>"><button class="btn btn-xs btn-outline-danger"><i class="fas fa-times"></i></button></form><?php endif; ?></li><?php endforeach; ?>
                        </ul>
                        <?php if (\App\Core\Auth::can('projects.manage')): ?>
                            <form method="post" action="<?= url('projects/milestones') ?>" class="form-inline mt-2"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $project['id'] ?>"><input class="form-control form-control-sm mr-1" name="name" placeholder="Milestone name" required><input type="date" class="form-control form-control-sm mr-1" name="due_date"><button class="btn btn-sm btn-primary">Add</button></form>
                            <hr><h5>Client portal</h5>
                            <form method="post" action="<?= url('projects/client-updates') ?>" class="mb-2"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $project['id'] ?>"><input class="form-control form-control-sm mb-1" name="title" placeholder="Update title" required><textarea class="form-control form-control-sm mb-1" name="body" rows="2" placeholder="Client-facing update" required></textarea><div class="form-inline"><select class="form-control form-control-sm mr-1" name="status"><option>On Track</option><option>At Risk</option><option>Blocked</option></select><label class="small mr-2"><input type="checkbox" name="visible_to_client" checked> Publish to client</label><button class="btn btn-sm btn-primary">Save update</button></div></form>
                            <form method="post" action="<?= url('projects/client-checklist') ?>" class="form-inline"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $project['id'] ?>"><input class="form-control form-control-sm mr-1" name="title" placeholder="Approved checklist item" required><label class="small mr-2"><input type="checkbox" name="approved" checked> Approved</label><button class="btn btn-sm btn-outline-primary">Add checklist item</button></form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="tab-pane" id="board">
                <div class="row">
                    <?php foreach (['To Do', 'In Progress', 'In Review', 'Approved', 'Complete'] as $col): ?>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="gt-card" style="background:var(--gt-surface-2)">
                                <div class="gt-card-body p-2">
                                    <h6 class="mb-2"><?= e($col) ?></h6>
                                    <?php foreach ($taskGroups[$col] as $t): ?>
                                        <div class="gt-card mb-2"><div class="gt-card-body p-2">
                                            <a href="#" class="font-weight-bold gt-task-open" data-task='<?= e(json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'><?= e($t['name']) ?></a>
                                            <small class="text-muted"><?= e($t['assignee_name'] ?: 'Unassigned') ?><?php if ($t['due_date']): ?> · <?= e($t['due_date']) ?><?php endif; ?></small>
                                            <div class="mt-2 d-flex align-items-center">
                                                <form method="post" action="<?= url('tasks/update') ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $t['id'] ?>"><input type="hidden" name="name" value="<?= e($t['name']) ?>"><input type="hidden" name="section" value="<?= e($t['section']) ?>"><select class="form-control form-control-sm" name="status" onchange="this.form.submit()"><?php foreach (['To Do','In Progress','In Review','Approved','Complete'] as $s): ?><option <?= $t['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></form>
                                                <form method="post" action="<?= url('tasks/delete') ?>" class="d-inline ml-auto" data-confirm="Delete this task?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button></form>
                                            </div>
                                        </div></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (\App\Core\Auth::can('projects.manage')): ?>
                    <form method="post" action="<?= url('tasks/store') ?>" class="mt-2"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $project['id'] ?>">
                        <div class="form-row">
                            <div class="col"><input class="form-control" name="name" placeholder="Task name" required></div>
                            <div class="col"><select class="form-control" name="status"><?php foreach (['To Do','In Progress','In Review','Approved','Complete'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
                            <div class="col"><select class="form-control" name="assignee_id"><option value="">Unassigned</option><?php foreach ($members as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
                            <div class="col"><select class="form-control" name="priority"><?php foreach (['Low','Medium','High'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
                            <div class="col-auto"><button class="btn btn-primary">Add Task</button></div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <div class="tab-pane" id="timeline">
                <ul class="list-unstyled">
                    <?php foreach ($milestones as $m): ?>
                        <li class="d-flex align-items-center py-2 border-bottom">
                            <i class="fas fa-flag mr-2 text-muted"></i>
                            <div class="flex-grow-1"><strong><?= e($m['name']) ?></strong><?php if ($m['due_date']): ?> <small class="text-muted">— <?= e($m['due_date']) ?></small><?php endif; ?></div>
                            <span class="badge badge-<?= $m['status'] === 'Completed' ? 'success' : 'warning' ?>"><?= e($m['status']) ?></span>
                        </li>
                    <?php endforeach; ?>
                    <?php if (!$milestones): ?><li class="text-muted py-3">No milestones yet.</li><?php endif; ?>
                </ul>
            </div>

            <div class="tab-pane" id="files">
                <?php if (\App\Core\Auth::can('projects.manage')): ?>
                    <form method="post" action="<?= url('projects/files') ?>" enctype="multipart/form-data" class="mb-3"><?= csrf_field() ?><input type="hidden" name="project_id" value="<?= $project['id'] ?>"><div class="form-inline"><input type="file" class="form-control-file mr-2" name="file" required><label class="small mr-2"><input type="checkbox" name="client_visible"> Approve for client</label><button class="btn btn-sm btn-primary">Upload</button></div></form>
                <?php endif; ?>
                <table class="table table-hover">
                    <thead><tr><th>Name</th><th>Size</th><th>Uploaded</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($files as $f): ?><tr><td><i class="fas fa-paperclip mr-2 text-muted"></i><?= e($f['name']) ?></td><td><?= e(round($f['size'] / 1024, 1)) ?> KB</td><td><?= e(date('d M Y', strtotime($f['created_at']))) ?> by <?= e($f['uploader_name'] ?: '—') ?></td><td><a class="btn btn-xs btn-outline-primary" href="<?= upload_url($f['file_path']) ?>" target="_blank"><i class="fas fa-download"></i></a></td></tr><?php endforeach; ?>
                        <?php if (!$files): ?><tr><td colspan="4" class="text-center text-muted py-4">No files.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="tab-pane" id="activity">
                <ul class="list-unstyled">
                    <?php foreach ($recentActivity as $a): ?><li class="py-1 border-bottom"><i class="fas fa-circle text-muted mr-2" style="font-size:.4rem"></i><?= e($a['action']) ?><?php if ($a['details']): ?> — <?= e($a['details']) ?><?php endif; ?> <small class="text-muted">· <?= e($a['full_name'] ?: 'System') ?> · <?= e(date('d M h:i A', strtotime($a['created_at']))) ?></small></li><?php endforeach; ?>
                    <?php if (!$recentActivity): ?><li class="text-muted">No activity yet.</li><?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php $compact = true; component('task-detail'); unset($compact); ?>
