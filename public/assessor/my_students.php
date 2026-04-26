<?php
require_once __DIR__ . '/../../app/layout.php';
require_role('assessor');

$user = current_user();
$pdo  = db();

$q = get('q');
$countSql = 'SELECT COUNT(*) FROM internship i
        JOIN student s ON s.student_id = i.student_id
        WHERE i.assessor_id = ?';
$dataSql = 'SELECT i.id AS internship_id, i.student_id, s.name AS student_name, s.programme,
               i.company_name, v.graded_count, v.final_score
        FROM internship i
        JOIN student s ON s.student_id = i.student_id
        LEFT JOIN v_internship_total v ON v.internship_id = i.id
        WHERE i.assessor_id = ?';
$params = [$user['id']];

if ($q !== '') {
    $countSql .= ' AND (i.student_id LIKE ? OR s.name LIKE ?)';
    $dataSql  .= ' AND (i.student_id LIKE ? OR s.name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$dataSql .= ' ORDER BY i.id DESC';

$pg = paginate($pdo, $countSql, $dataSql, $params);
$rows = $pg['rows'];

layout_start('My Students');
?>

<div class="card">
    <h3 class="card-title">Students Assigned to Me</h3>
    <form class="searchbar" method="get">
        <input name="q" placeholder="Search by student ID or name" value="<?= e($q) ?>">
        <button class="btn">Search</button>
        <?php if ($q !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('assessor/my_students.php')) ?>">Clear</a>
        <?php endif; ?>
    </form>

    <table class="data">
        <thead>
        <tr>
            <th>#</th><th>Student</th><th>Programme</th><th>Company</th>
            <th>Status</th><th>Final</th><th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <?php
                $graded = (int) ($r['graded_count'] ?? 0);
                $isFull = $graded === 8;
            ?>
            <tr>
                <td>#<?= (int) $r['internship_id'] ?></td>
                <td><?= e($r['student_id']) ?> — <?= e($r['student_name']) ?></td>
                <td><?= e($r['programme']) ?></td>
                <td><?= e($r['company_name']) ?></td>
                <td>
                    <?php if ($isFull): ?>
                        <span class="badge badge-success">Graded</span>
                    <?php elseif ($graded > 0): ?>
                        <span class="badge badge-warning">Partial (<?= $graded ?>/8)</span>
                    <?php else: ?>
                        <span class="badge badge-muted">Not started</span>
                    <?php endif; ?>
                </td>
                <td><?= $isFull ? e($r['final_score']) : '—' ?></td>
                <td>
                    <a class="btn" href="<?= e(url('assessor/grade.php?internship_id=' . (int) $r['internship_id'])) ?>">
                        <?= $graded > 0 ? 'Edit Marks' : 'Grade' ?>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--c-muted)">
                No students assigned to you yet.
            </td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?= pagination_html($pg) ?>
</div>

<?php
layout_end();
