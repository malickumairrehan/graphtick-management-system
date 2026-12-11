<?php
$status = $status ?? '';
$map = [
    'Active' => ['green', 'Active'], 'Present' => ['green', 'Present'], 'Paid' => ['green', 'Paid'],
    'Approved' => ['green', 'Approved'], 'Completed' => ['green', 'Completed'],
    'Inactive' => ['grey', 'Inactive'], 'Absent' => ['red', 'Absent'], 'Rejected' => ['red', 'Rejected'],
    'Late' => ['yellow', 'Late'], 'Pending' => ['yellow', 'Pending'], 'On Hold' => ['yellow', 'On Hold'],
    'Partially Paid' => ['yellow', 'Partially Paid'], 'Draft' => ['grey', 'Draft'],
    'On Leave' => ['blue', 'On Leave'], 'Holiday' => ['blue', 'Holiday'], 'Half-Day' => ['blue', 'Half-Day'],
];
[$color, $label] = $map[$status] ?? ['neutral', $status !== '' ? $status : '—'];
?>
<span class="gt-badge gt-badge-<?= $color ?>"><?= e($label) ?></span>
