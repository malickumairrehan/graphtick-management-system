<?php
$first = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int) date('t', $first);
$startDow = (int) date('w', $first);
$today = date('Y-m-d');
$byDate = [];
foreach ($tasks as $t) { if ($t['due_date']) $byDate[$t['due_date']][] = $t; }
$eventsByDate = [];
foreach ($milestones as $m) { $eventsByDate[$m['due_date']][] = ['label' => $m['project_name'].' · '.$m['name'], 'kind' => 'milestone']; }
foreach ($deadlines as $d) { $eventsByDate[$d['due_date']][] = ['label' => $d['name'].' deadline', 'kind' => 'deadline']; }
$prevMonth = $month === 1 ? 12 : $month - 1;
$prevYear = $month === 1 ? $year - 1 : $year;
$nextMonth = $month === 12 ? 1 : $month + 1;
$nextYear = $month === 12 ? $year + 1 : $year;
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks') ?>">&#128203; List</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/board') ?>">&#129513; Board</a>
        <a class="gt-btn gt-btn-secondary gt-btn-sm" href="<?= url('my-tasks/calendar') ?>">&#128197; Calendar</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/timeline') ?>">&#128200; Timeline</a>
        <a class="gt-btn gt-btn-ghost gt-btn-sm" href="<?= url('my-tasks/dashboard') ?>">&#128202; Dashboard</a>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a class="gt-icon-btn" href="<?= url('my-tasks/calendar', ['month' => $prevMonth, 'year' => $prevYear, 'view' => $view]) ?>"><i class="fas fa-chevron-left"></i></a>
        <strong><?= date('F Y', $first) ?></strong>
        <a class="gt-icon-btn" href="<?= url('my-tasks/calendar', ['month' => $nextMonth, 'year' => $nextYear, 'view' => $view]) ?>"><i class="fas fa-chevron-right"></i></a>
        <select class="form-control form-control-sm" onchange="location.href='<?= url('my-tasks/calendar', ['month' => $month, 'year' => $year, 'date' => $anchor]) ?>&view='+this.value"><option value="month" <?= $view === 'month' ? 'selected' : '' ?>>Month</option><option value="week" <?= $view === 'week' ? 'selected' : '' ?>>Week</option><option value="day" <?= $view === 'day' ? 'selected' : '' ?>>Day</option></select>
    </div>
</div>
<form method="get" action="<?= e(public_url('index.php')) ?>" class="d-flex align-items-center gap-2 flex-wrap mb-3">
    <input type="hidden" name="route" value="my-tasks/calendar">
    <input type="hidden" name="month" value="<?= (int) $month ?>"><input type="hidden" name="year" value="<?= (int) $year ?>"><input type="hidden" name="view" value="<?= e($view) ?>">
    <div class="gt-search" style="max-width:260px"><span class="gt-search-icon"><i class="fas fa-search"></i></span><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search tasks…"></div>
    <select class="form-control form-control-sm" name="status"><option value="">All statuses</option><?php foreach (['To Do','In Progress','In Review','Approved','Complete'] as $s): ?><option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <select class="form-control form-control-sm" name="priority"><option value="">All priorities</option><?php foreach (['Low','Medium','High'] as $s): ?><option value="<?= e($s) ?>" <?= $filters['priority'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <button class="gt-btn gt-btn-secondary gt-btn-sm">Apply</button>
</form>

<?php if ($view === 'month'): ?>
    <table class="table table-bordered gt-calendar mb-0">
        <thead><tr><?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d): ?><th class="text-center"><?= $d ?></th><?php endforeach; ?></tr></thead>
        <tbody>
            <?php for ($r = 0; $r < 6; $r++): ?>
                <tr>
                    <?php for ($c = 0; $c < 7; $c++): $dayNum = $r * 7 + $c - $startDow + 1; ?>
                        <?php if ($dayNum >= 1 && $dayNum <= $daysInMonth): $date = sprintf('%04d-%02d-%02d', $year, $month, $dayNum); ?>
                            <td class="gt-calendar-day" data-date="<?= $date ?>" style="height:110px;width:14.28%;vertical-align:top">
                                <div class="gt-cal-date <?= $date === $today ? 'gt-today' : '' ?>"><?= $dayNum ?></div>
                                <?php foreach ($byDate[$date] ?? [] as $t): ?>
                                    <div class="gt-cal-task gt-task-open <?= $t['status'] === 'Complete' ? 'gt-cal-done' : '' ?>" draggable="true" data-task-id="<?= $t['id'] ?>" data-task='<?= e(json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>' title="<?= e($t['name']) ?>"><?= e($t['name']) ?></div>
                                <?php endforeach; ?>
                                <?php foreach ($eventsByDate[$date] ?? [] as $event): ?><div class="small text-info"><i class="fas fa-<?= $event['kind'] === 'milestone' ? 'flag' : 'clock' ?> mr-1"></i><?= e($event['label']) ?></div><?php endforeach; ?>
                            </td>
                        <?php else: ?><td class="gt-cal-empty"></td><?php endif; ?>
                    <?php endfor; ?>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>
<?php else: ?>
    <?php $anchorDate = new DateTimeImmutable($anchor); $dates = $view === 'day' ? [$anchor] : array_map(fn($i) => $anchorDate->modify('monday this week')->modify("+$i days")->format('Y-m-d'), range(0, 6)); ?>
    <div class="list-group">
        <?php foreach ($dates as $d): ?>
            <div class="list-group-item gt-cal-day" data-date="<?= $d ?>">
                <strong><?= date('D, M j', strtotime($d)) ?></strong>
                <div class="mt-1">
                            <?php foreach ($byDate[$d] ?? [] as $t): ?><span class="badge badge-secondary mr-1 gt-cal-task gt-task-open" draggable="true" data-task-id="<?= $t['id'] ?>" data-task='<?= e(json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'><?= e($t['name']) ?></span><?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php component('task-detail'); ?>

<?php $pageScript = '<script>
document.querySelectorAll(".gt-cal-task").forEach(function(el){el.addEventListener("dragstart",function(e){e.dataTransfer.setData("text/plain",el.dataset.taskId);});});
document.querySelectorAll(".gt-calendar-day, .gt-cal-day").forEach(function(day){day.addEventListener("dragover",function(e){e.preventDefault();day.classList.add("gt-drag-over");});day.addEventListener("dragleave",function(){day.classList.remove("gt-drag-over");});day.addEventListener("drop",function(e){e.preventDefault();day.classList.remove("gt-drag-over");var id=e.dataTransfer.getData("text/plain");Graphtick.postJSON("tasks/reschedule",{id:id,due_date:day.dataset.date}).then(function(d){if(d.success)location.reload();else Graphtick.toast(d.message,"error");});});});
</script>'; ?>
