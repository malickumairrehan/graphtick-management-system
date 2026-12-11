<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php component('avatar', ['name' => \App\Core\Auth::user()['full_name'], 'src' => \App\Core\Auth::user()['photo'] ? upload_url(\App\Core\Auth::user()['photo']) : null, 'size' => 34]); ?>
        <div class="dropdown">
            <button class="gt-btn gt-btn-secondary gt-btn-sm dropdown-toggle" data-toggle="dropdown">My Tasks</button>
            <div class="dropdown-menu"><a class="dropdown-item" href="<?= url('my-tasks') ?>">My Tasks</a><a class="dropdown-item" href="<?= url('notifications') ?>">Inbox</a></div>
        </div>
        <a class="gt-btn gt-btn-ghost gt-btn-sm <?= $sort === 'due_date' && empty($_GET['board']) ? '' : '' ?>" href="<?= url('my-tasks') ?>">&#128203; List</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/board') ?>">&#129513; Board</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/timeline') ?>">&#128200; Timeline</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/calendar') ?>">&#128197; Calendar</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/dashboard') ?>">&#128202; Dashboard</a>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="gt-btn gt-btn-ghost gt-btn-sm is-disabled" style="opacity:.5">+ Add View</span>
    </div>
</div>

<div class="d-flex align-items-center gap-2 flex-wrap mb-3">
    <button class="gt-btn gt-btn-primary gt-btn-sm" data-gt-modal-open="#gt-task-modal">&#10133; Add Task</button>
    <form method="get" action="<?= e(public_url('index.php')) ?>" class="d-flex align-items-center gap-2 flex-wrap" data-task-filter-form>
        <input type="hidden" name="route" value="my-tasks">
        <div class="gt-search" style="max-width:260px"><span class="gt-search-icon"><i class="fas fa-search"></i></span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search tasks…"></div>
        <select class="form-control form-control-sm" name="status"><option value="">All statuses</option><?php foreach (['To Do','In Progress','In Review','Approved','Complete'] as $s): ?><option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
        <select class="form-control form-control-sm" name="priority"><option value="">All priorities</option><?php foreach (['Low','Medium','High'] as $s): ?><option value="<?= e($s) ?>" <?= $filterPriority === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
        <select class="form-control form-control-sm" name="visibility"><option value="">All visibility</option><?php foreach (['Private','Public','Project Members'] as $s): ?><option value="<?= e($s) ?>" <?= $filterVisibility === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
        <select class="form-control form-control-sm" name="sort"><option value="due_date" <?= $sort === 'due_date' ? 'selected' : '' ?>>Sort: Due Date</option><option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Sort: Priority</option><option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Sort: Name</option><option value="status" <?= $sort === 'status' ? 'selected' : '' ?>>Sort: Status</option></select>
        <select class="form-control form-control-sm" name="group"><option value="smart" <?= $group === 'smart' ? 'selected' : '' ?>>Group: Smart sections</option><option value="section" <?= $group === 'section' ? 'selected' : '' ?>>Group: Section</option><option value="status" <?= $group === 'status' ? 'selected' : '' ?>>Group: Status</option><option value="project" <?= $group === 'project' ? 'selected' : '' ?>>Group: Project</option><option value="assignee" <?= $group === 'assignee' ? 'selected' : '' ?>>Group: Assignee</option><option value="priority" <?= $group === 'priority' ? 'selected' : '' ?>>Group: Priority</option></select>
        <button type="submit" class="gt-btn gt-btn-secondary gt-btn-sm"><i class="fas fa-filter mr-1"></i>Apply</button>
    </form>
    <?php component('icon-button', ['icon' => 'share-alt', 'label' => 'Share', 'attrs' => 'data-gt-share']); ?>
    <div class="dropdown"><button class="gt-btn gt-btn-ghost gt-btn-sm dropdown-toggle" data-toggle="dropdown"><i class="fas fa-columns mr-1"></i>Columns</button><div class="dropdown-menu p-2"><label class="dropdown-item"><input type="checkbox" data-gt-column="visibility" checked> Visibility</label><label class="dropdown-item"><input type="checkbox" data-gt-column="assignee" checked> Assignee</label><label class="dropdown-item"><input type="checkbox" data-gt-column="priority" checked> Priority</label></div></div>
    <?php component('icon-button', ['icon' => 'moon', 'label' => 'Theme', 'attrs' => 'data-gt-theme-toggle']); ?>
</div>

<?php foreach ($sections as $section => $items): ?>
    <?php if (!$items) continue; ?>
    <div class="gt-card mb-3">
        <div class="gt-card-header d-flex align-items-center justify-content-between" data-gt-section-toggle>
            <h3 class="gt-card-title" style="font-size:.95rem"><i class="fas fa-chevron-down mr-2 gt-chevron"></i><?= e($section) ?> <span class="text-muted small">(<?= count($items) ?>)</span></h3>
        </div>
        <div class="table-responsive gt-section-body">
            <table class="table table-hover mb-0">
                <thead><tr><th style="width:36px"></th><th>Name</th><th>Due Date</th><th>Collaborators</th><th>Projects</th><th data-gt-col="visibility">Visibility</th><th data-gt-col="priority">Priority</th><th>Status</th><th data-gt-col="assignee">Assignee</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $t): ?>
                        <tr>
                            <td><form method="post" action="<?= url('tasks/complete') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="gt-icon-btn" title="Complete"><i class="far <?= $t['status'] === 'Complete' ? 'fa-check-circle text-success' : 'fa-circle text-muted' ?>"></i></button></form></td>
                            <td><a href="#" class="gt-task-open" data-task='<?= e(json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'><?= e($t['name']) ?></a></td>
                            <td class="<?= $t['due_date'] && $t['due_date'] < date('Y-m-d') && $t['status'] !== 'Complete' ? 'text-danger font-weight-bold' : '' ?>"><?= e($t['due_date'] ?: '—') ?><?php if ($t['status'] === 'Complete' && $t['completed_at']): ?><br><small class="text-muted"><?= e(date('d M', strtotime($t['completed_at']))) ?></small><?php endif; ?></td>
                            <td><div class="d-flex"><?php foreach (array_slice($t['collaborators'], 0, 3) as $c): ?><?php component('avatar', ['name' => $c['full_name'], 'src' => $c['photo'] ? upload_url($c['photo']) : null, 'size' => 24]); ?><?php endforeach; ?></div></td>
                            <td><?= e($t['project_name'] ?: '—') ?></td>
                            <td data-gt-col="visibility" data-gt-inline="visibility" data-task-id="<?= $t['id'] ?>"><?= e($t['visibility']) ?></td>
                            <td data-gt-col="priority" data-gt-inline="priority" data-task-id="<?= $t['id'] ?>"><?php component('priority-badge', ['priority' => $t['priority']]); ?></td>
                            <td><?php component('status-badge', ['status' => $t['status']]); ?></td>
                            <td data-gt-col="assignee"><?= e($t['assignee_name'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$tasks): ?><?php component('empty-state', ['title' => 'No tasks', 'message' => 'Create your first task to get started.']); ?><?php endif; ?>

<div class="gt-modal-backdrop" id="gt-task-modal" role="dialog" aria-modal="true">
    <div class="gt-modal">
        <div class="gt-modal-header"><div class="gt-modal-title">Add Task</div><button type="button" class="gt-icon-btn" data-gt-modal-close><i class="fas fa-times"></i></button></div>
        <form method="post" action="<?= url('tasks/store') ?>"><?= csrf_field() ?>
            <div class="gt-modal-body">
                <div class="form-group"><label class="required">Title</label><input class="form-control" name="name" required></div>
                <div class="form-group"><label>Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Assignee</label><select class="form-control" name="assignee_id"><option value="">Unassigned</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group col-md-6"><label>Project</label><select class="form-control" name="project_id"><option value="">—</option><?php foreach ($projects as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label>Status</label><select class="form-control" name="status"><?php foreach (['To Do','In Progress','In Review','Approved','Complete'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
                    <div class="form-group col-md-4"><label>Priority</label><select class="form-control" name="priority"><?php foreach (['Low','Medium','High'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
                    <div class="form-group col-md-4"><label>Visibility</label><select class="form-control" name="visibility"><?php foreach (['Private','Public','Project Members'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Due Date</label><input type="date" class="form-control" name="due_date"></div>
                    <div class="form-group col-md-6"><label>Due Time</label><input type="time" class="form-control" name="due_time"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Tags</label><input class="form-control" name="tags" placeholder="comma,separated"></div>
                    <div class="form-group col-md-6"><label>Estimated Hours</label><input type="number" step="0.5" class="form-control" name="estimated_hours"></div>
                </div>
                <div class="form-group"><label>Collaborators</label><select multiple class="form-control" name="collaborator_ids[]" style="min-height:70px"><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="gt-modal-footer"><button class="gt-btn gt-btn-primary">Create Task</button><button type="button" class="gt-btn gt-btn-ghost" data-gt-modal-close>Cancel</button></div>
        </form>
    </div>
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
                <div class="form-group col-md-6"><label>Assignee</label><select class="form-control" name="assignee_id" id="gt-t-assignee"><option value="">Unassigned</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group col-md-6"><label>Project</label><select class="form-control" name="project_id" id="gt-t-project"><option value="">—</option><?php foreach ($projects as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>Due Date</label><input type="date" class="form-control" name="due_date" id="gt-t-due"></div>
                <div class="form-group col-md-6"><label>Visibility</label><select class="form-control" name="visibility" id="gt-t-visibility"><?php foreach (['Private','Public','Project Members'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>Tags</label><input class="form-control" name="tags" id="gt-t-tags"></div>
                <div class="form-group col-md-6"><label>Estimated Hours</label><input type="number" step="0.5" class="form-control" name="estimated_hours" id="gt-t-hours"></div>
            </div>
            <div class="form-group"><label>Collaborators</label><select multiple class="form-control" name="collaborator_ids[]" id="gt-t-collab" style="min-height:70px"><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="gt-slide-over-footer"><button class="gt-btn gt-btn-primary">Save</button><button type="button" class="gt-btn gt-btn-ghost" data-gt-slide-close>Close</button></div>
    </form>
</aside>

<?php component('task-detail'); ?>
<?php $pageScript = '<script>
function gtTaskFill(t){gtId.value=t.id;gtName.value=t.name||"";gtDesc.value=t.description||"";gtStatus.value=t.status||"To Do";gtPriority.value=t.priority||"Medium";gtAssignee.value=t.assignee_id||"";gtProject.value=t.project_id||"";gtDue.value=t.due_date||"";gtVisibility.value=t.visibility||"Private";gtTags.value=t.tags||"";gtHours.value=t.estimated_hours||"";var c=(t.collaborators||[]).map(function(x){return x.id});[...gtCollab.options].forEach(function(o){o.selected=c.includes(parseInt(o.value))});}
document.querySelectorAll("[data-gt-section-toggle]").forEach(function(h){h.addEventListener("click",function(){var body=h.nextElementSibling;if(body){body.style.display=body.style.display==="none"?"":"none";var ch=h.querySelector(".gt-chevron");if(ch)ch.className=ch.className.indexOf("fa-chevron-down")>-1?"fas fa-chevron-right mr-2 gt-chevron":"fas fa-chevron-down mr-2 gt-chevron";}});});
document.querySelectorAll("[data-gt-column]").forEach(function(box){box.addEventListener("change",function(){document.querySelectorAll("[data-gt-col=\""+box.dataset.gtColumn+"\"]").forEach(function(cell){cell.style.display=box.checked?"":"none";});});});
document.querySelectorAll("[data-gt-inline]").forEach(function(cell){cell.title="Double-click to edit";cell.addEventListener("dblclick",function(){var input=document.createElement("input"),old=cell.textContent.trim();input.className="form-control form-control-sm";input.value=old;cell.textContent="";cell.appendChild(input);input.focus();input.addEventListener("blur",function(){Graphtick.postJSON("tasks/inline",{id:cell.dataset.taskId,field:cell.dataset.gtInline,value:input.value.trim()}).then(function(d){if(d.success)location.reload();else{cell.textContent=old;Graphtick.toast(d.message,"error");}});});});});
var gtId=document.getElementById("gt-t-id"),gtName=document.getElementById("gt-t-name"),gtDesc=document.getElementById("gt-t-desc"),gtStatus=document.getElementById("gt-t-status"),gtPriority=document.getElementById("gt-t-priority"),gtAssignee=document.getElementById("gt-t-assignee"),gtProject=document.getElementById("gt-t-project"),gtDue=document.getElementById("gt-t-due"),gtVisibility=document.getElementById("gt-t-visibility"),gtTags=document.getElementById("gt-t-tags"),gtHours=document.getElementById("gt-t-hours"),gtCollab=document.getElementById("gt-t-collab");
</script>'; ?>
