<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks') ?>">&#128203; List</a>
        <a class="gt-btn gt-btn-secondary gt-btn-sm" href="<?= url('my-tasks/board') ?>">&#129513; Board</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/calendar') ?>">&#128197; Calendar</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/timeline') ?>">&#128200; Timeline</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/dashboard') ?>">&#128202; Dashboard</a>
    </div>
</div>
<form method="get" action="<?= e(public_url('index.php')) ?>" class="d-flex align-items-center gap-2 flex-wrap mb-3">
    <input type="hidden" name="route" value="my-tasks/board">
    <div class="gt-search" style="max-width:260px"><span class="gt-search-icon"><i class="fas fa-search"></i></span><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search tasks…"></div>
    <select class="form-control form-control-sm" name="status"><option value="">All statuses</option><?php foreach (['To Do','In Progress','In Review','Approved','Complete'] as $s): ?><option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <select class="form-control form-control-sm" name="priority"><option value="">All priorities</option><?php foreach (['Low','Medium','High'] as $s): ?><option value="<?= e($s) ?>" <?= $filters['priority'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <select class="form-control form-control-sm" name="sort"><option value="due_date" <?= $filters['sort'] === 'due_date' ? 'selected' : '' ?>>Sort: Due date</option><option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Sort: Name</option><option value="priority" <?= $filters['sort'] === 'priority' ? 'selected' : '' ?>>Sort: Priority</option></select>
    <button class="gt-btn gt-btn-secondary gt-btn-sm">Apply</button>
</form>
<div class="d-flex flex-nowrap overflow-auto pb-3" style="gap:12px">
    <?php foreach (['To Do', 'In Progress', 'In Review', 'Approved', 'Complete'] as $col): ?>
        <div class="gt-card flex-shrink-0 gt-column" style="width:280px" data-status-column="<?= e($col) ?>">
            <div class="gt-card-body p-2">
                <h6 class="mb-2"><?= e($col) ?></h6>
                <div class="gt-column-body">
                    <?php foreach ($tasks as $t): if ($t['status'] !== $col) continue; ?>
                        <div class="gt-card mb-2 gt-task-card" draggable="true" data-task-id="<?= $t['id'] ?>">
                            <div class="gt-card-body p-2">
                                <a href="#" class="gt-task-open font-weight-bold" data-task='<?= e(json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'><?= e($t['name']) ?></a>
                                <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                                    <?php component('priority-badge', ['priority' => $t['priority']]); ?>
                                    <?php if ($t['due_date']): ?><span class="badge badge-<?= $t['due_date'] < date('Y-m-d') && $t['status'] !== 'Complete' ? 'danger' : 'secondary' ?>"><?= e($t['due_date']) ?></span><?php endif; ?>
                                </div>
                                <div class="small text-muted mt-1"><i class="fas fa-briefcase mr-1"></i><?= e($t['project_name'] ?: 'No project') ?></div>
                                <?php if ((int) ($t['subtasks']['total'] ?? 0) > 0): ?><div class="small text-muted"><i class="fas fa-tasks mr-1"></i><?= (int) $t['subtasks']['done'] ?>/<?= (int) $t['subtasks']['total'] ?> subtasks</div><?php endif; ?>
                                <div class="mt-2"><?php component('avatar', ['name' => $t['assignee_name'] ?: 'Unassigned', 'size' => 24]); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="post" action="<?= url('tasks/store') ?>" class="mt-2"><?= csrf_field() ?><input type="hidden" name="status" value="<?= e($col) ?>"><div class="input-group input-group-sm"><input class="form-control" name="name" placeholder="Add task…" required><div class="input-group-append"><button class="btn btn-primary"><i class="fas fa-plus"></i></button></div></div></form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="gt-slide-over-backdrop" id="gt-task-detail-backdrop"></div>
<aside class="gt-slide-over" id="gt-task-detail" role="dialog" aria-modal="true" style="display:none">
    <form method="post" action="<?= url('tasks/update') ?>" id="gt-task-form"><?= csrf_field() ?><input type="hidden" name="id" id="gt-t-id">
        <div class="gt-slide-over-header"><div class="gt-modal-title">Task Details</div><button type="button" class="gt-icon-btn" data-gt-slide-close><i class="fas fa-times"></i></button></div>
        <div class="gt-slide-over-body">
            <div class="form-group"><input class="form-control form-control-lg" name="name" id="gt-t-name" placeholder="Task title" required></div>
            <div class="form-group"><textarea class="form-control" name="description" id="gt-t-desc" rows="3" placeholder="Description"></textarea></div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>Status</label><select class="form-control" name="status" id="gt-t-status"><?php foreach (['To Do','In Progress','In Review','Approved','Complete'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
                <div class="form-group col-md-6"><label>Priority</label><select class="form-control" name="priority" id="gt-t-priority"><?php foreach (['Low','Medium','High'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>Due Date</label><input type="date" class="form-control" name="due_date" id="gt-t-due"></div>
                <div class="form-group col-md-6"><label>Visibility</label><select class="form-control" name="visibility" id="gt-t-visibility"><?php foreach (['Private','Public','Project Members'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
            </div>
        </div>
        <div class="gt-slide-over-footer"><button class="gt-btn gt-btn-primary">Save</button><button type="button" class="gt-btn gt-btn-ghost" data-gt-slide-close>Close</button></div>
    </form>
</aside>
<?php $compact = true; component('task-detail'); unset($compact); ?>

<?php $pageScript = '<script>
function gtTaskFill(t){gtId.value=t.id;gtName.value=t.name||"";gtDesc.value=t.description||"";gtStatus.value=t.status||"To Do";gtPriority.value=t.priority||"Medium";gtDue.value=t.due_date||"";gtVisibility.value=t.visibility||"Private";}
var gtId=document.getElementById("gt-t-id"),gtName=document.getElementById("gt-t-name"),gtDesc=document.getElementById("gt-t-desc"),gtStatus=document.getElementById("gt-t-status"),gtPriority=document.getElementById("gt-t-priority"),gtDue=document.getElementById("gt-t-due"),gtVisibility=document.getElementById("gt-t-visibility");
document.querySelectorAll(".gt-task-card").forEach(function(card){card.addEventListener("dragstart",function(e){e.dataTransfer.setData("text/plain",card.dataset.taskId);});});
document.querySelectorAll("[data-status-column]").forEach(function(col){col.addEventListener("dragover",function(e){e.preventDefault();col.classList.add("gt-drag-over");});col.addEventListener("dragleave",function(){col.classList.remove("gt-drag-over");});col.addEventListener("drop",function(e){e.preventDefault();col.classList.remove("gt-drag-over");var id=e.dataTransfer.getData("text/plain");Graphtick.postJSON("tasks/move",{id:id,status:col.dataset.statusColumn}).then(function(d){if(d.success)location.reload();else Graphtick.toast(d.message,"error");});});});
</script>'; ?>
