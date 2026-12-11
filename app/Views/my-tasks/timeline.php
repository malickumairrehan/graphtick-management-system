<?php
$groups = [];
foreach ($tasks as $t) {
    $groups[$t['project_name'] ?: 'No project'][] = $t;
}
$dates = [];
foreach ($tasks as $t) {
    if ($t['start_date']) $dates[] = $t['start_date'];
    if ($t['due_date']) $dates[] = $t['due_date'];
}
$min = $dates ? min($dates) : date('Y-m-d');
$max = $dates ? max($dates) : date('Y-m-d', strtotime('+30 days'));
$cur = new DateTimeImmutable($min);
$end = (new DateTimeImmutable($max))->modify('+7 days');
$range = [];
while ($cur <= $end) { $range[] = $cur->format('Y-m-d'); $cur = $cur->modify('+1 day'); }
$depMap = [];
foreach ($deps as $d) { $depMap[$d['task_id']][] = $d; }
$taskNames = [];
foreach ($tasks as $t) { $taskNames[$t['id']] = $t['name']; }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks') ?>">&#128203; List</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/board') ?>">&#129513; Board</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/calendar') ?>">&#128197; Calendar</a>
        <a class="gt-btn gt-btn-secondary gt-btn-sm" href="<?= url('my-tasks/timeline') ?>">&#128200; Timeline</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/dashboard') ?>">&#128202; Dashboard</a>
    </div>
</div>

<form method="get" action="<?= e(public_url('index.php')) ?>" class="d-flex align-items-center gap-2 flex-wrap mb-3">
    <input type="hidden" name="route" value="my-tasks/timeline">
    <div class="gt-search" style="max-width:260px"><span class="gt-search-icon"><i class="fas fa-search"></i></span><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search tasks…"></div>
    <select class="form-control form-control-sm" name="status"><option value="">All statuses</option><?php foreach (['To Do','In Progress','In Review','Approved','Complete'] as $s): ?><option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <select class="form-control form-control-sm" name="priority"><option value="">All priorities</option><?php foreach (['Low','Medium','High'] as $s): ?><option value="<?= e($s) ?>" <?= $filters['priority'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <button class="gt-btn gt-btn-secondary gt-btn-sm">Apply</button>
</form>

<div class="gt-timeline overflow-auto">
    <table class="table table-bordered mb-0" style="min-width:<?= count($range) * 36 ?>px">
        <thead><tr><th style="min-width:200px">Project / Task</th><?php foreach ($range as $d): ?><th class="text-center" style="font-size:.6rem"><?= date('j M', strtotime($d)) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
            <?php foreach ($groups as $project => $ptasks): ?>
                <tr><td colspan="<?= count($range) + 1 ?>" class="gt-tl-group"><?= e($project) ?></td></tr>
                <?php foreach ($ptasks as $t): ?>
                    <tr data-task-id="<?= $t['id'] ?>" data-start="<?= e($t['start_date'] ?: '') ?>" data-due="<?= e($t['due_date'] ?: '') ?>">
                        <td class="gt-tl-label">
                            <div class="d-flex align-items-center gt-task-open" draggable="true" data-task='<?= e(json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                <?php component('avatar', ['name' => $t['assignee_name'] ?: 'Unassigned', 'size' => 20]); ?>
                                <span class="ml-1"><?= e($t['name']) ?></span>
                            </div>
                            <?php if (!empty($depMap[$t['id']])): ?><small class="text-muted">⛓ <?php foreach ($depMap[$t['id']] as $d): ?><?= e($taskNames[$d['depends_on_id']] ?? '?') ?> (<?= e($d['type']) ?>)<?php endforeach; ?></small><?php endif; ?>
                        </td>
                        <?php foreach ($range as $d): $isBar = ($t['start_date'] && $d >= $t['start_date'] && $d <= ($t['due_date'] ?: $t['start_date'])) || (!$t['start_date'] && $t['due_date'] === $d); ?>
                            <td class="gt-tl-cell <?= $isBar ? 'gt-tl-bar' : '' ?>" data-date="<?= $d ?>" <?= $isBar ? 'draggable="true"' : '' ?>><?= $isBar && $t['due_date'] === $d ? '▲' : '' ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php $pageScript = '<script>
// Drag a task label or timeline bar onto a date cell to reschedule.
document.querySelectorAll(".gt-tl-label, .gt-tl-bar").forEach(function(el){el.addEventListener("dragstart",function(e){var row=el.closest("tr");e.dataTransfer.setData("text/plain",row.dataset.taskId);e.dataTransfer.setData("start",row.dataset.start||"");e.dataTransfer.setData("due",row.dataset.due||"");});});
document.querySelectorAll(".gt-tl-cell").forEach(function(cell){cell.addEventListener("dragover",function(e){e.preventDefault();cell.classList.add("gt-drag-over");});cell.addEventListener("dragleave",function(){cell.classList.remove("gt-drag-over");});cell.addEventListener("drop",function(e){e.preventDefault();cell.classList.remove("gt-drag-over");var id=e.dataTransfer.getData("text/plain"),start=e.dataTransfer.getData("start"),due=e.dataTransfer.getData("due"),payload={id:id,due_date:cell.dataset.date};if(start&&due){var days=Math.round((new Date(due)-new Date(start))/86400000),newStart=new Date(cell.dataset.date);newStart.setDate(newStart.getDate()-days);payload.start_date=newStart.toISOString().slice(0,10);}Graphtick.postJSON("tasks/reschedule",payload).then(function(d){if(d.success)location.reload();else Graphtick.toast(d.message,"error");});});});
</script>'; ?>
<?php component('task-detail'); ?>
