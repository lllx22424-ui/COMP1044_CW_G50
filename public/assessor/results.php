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

$detailId = (int) get('detail');
$detail = null;
$detailRows = [];
if ($detailId > 0) {
    $stmt = $pdo->prepare(
        'SELECT i.*, s.name AS student_name, s.programme,
                v.graded_count, v.final_score
         FROM internship i
         JOIN student s ON s.student_id = i.student_id
         LEFT JOIN v_internship_total v ON v.internship_id = i.id
         WHERE i.id = ? AND i.assessor_id = ?'
    );
    $stmt->execute([$detailId, $user['id']]);
    $detail = $stmt->fetch() ?: null;

    if ($detail) {
        $stmt = $pdo->prepare(
            'SELECT c.code, c.name, c.weight, r.score, r.comment, r.assessed_at
             FROM assessment_criterion c
             LEFT JOIN assessment_result r
                    ON r.criterion_code = c.code AND r.internship_id = ?
             ORDER BY c.sort_order'
        );
        $stmt->execute([$detailId]);
        $detailRows = $stmt->fetchAll();
    }
}

layout_start('My Results');
?>

<?php if ($detail): ?>
    <div class="card">
        <h3 class="card-title">
            Internship #<?= (int) $detail['id'] ?> — <?= e($detail['student_name']) ?>
        </h3>
        <p>
            <strong>Student ID:</strong> <?= e($detail['student_id']) ?> ·
            <strong>Programme:</strong> <?= e($detail['programme']) ?> ·
            <strong>Company:</strong> <?= e($detail['company_name']) ?>
        </p>
        <table class="data">
            <thead>
            <tr><th>Code</th><th>Criterion</th><th>Weight</th><th>Score</th><th>Weighted</th><th>Comment</th></tr>
            </thead>
            <tbody>
            <?php foreach ($detailRows as $d): ?>
                <tr>
                    <td><?= e($d['code']) ?></td>
                    <td><?= e($d['name']) ?></td>
                    <td><?= e($d['weight']) ?>%</td>
                    <td><?= $d['score'] !== null ? e($d['score']) : '—' ?></td>
                    <td><?= $d['score'] !== null ? number_format($d['score'] * $d['weight'] / 100, 2) : '—' ?></td>
                    <td><?= e($d['comment'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="total-preview">
            <?php if ((int) $detail['graded_count'] === 8): ?>
                Final Score: <strong><?= e($detail['final_score']) ?></strong> / 100
            <?php else: ?>
                Pending — <?= (int) $detail['graded_count'] ?> of 8 criteria graded.
            <?php endif; ?>
        </div>
        <div class="actions">
            <a class="btn" href="<?= e(url('assessor/grade.php?internship_id=' . (int) $detail['id'])) ?>">Edit Marks</a>
            <a class="btn btn-secondary" href="<?= e(url('assessor/results.php')) ?>">Back to list</a>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h3 class="card-title">My Graded Internships</h3>
    <form class="searchbar" method="get">
        <input name="q" placeholder="Search by student ID or name" value="<?= e($q) ?>">
        <button class="btn">Search</button>
        <?php if ($q !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('assessor/results.php')) ?>">Clear</a>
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
            <?php $isFull = (int) ($r['graded_count'] ?? 0) === 8; ?>
            <tr>
                <td>#<?= (int) $r['internship_id'] ?></td>
                <td><?= e($r['student_id']) ?> — <?= e($r['student_name']) ?></td>
                <td><?= e($r['programme']) ?></td>
                <td><?= e($r['company_name']) ?></td>
                <td>
                    <?php if ($isFull): ?>
                        <span class="badge badge-success">Graded</span>
                    <?php else: ?>
                        <span class="badge badge-muted">Pending (<?= (int) ($r['graded_count'] ?? 0) ?>/8)</span>
                    <?php endif; ?>
                </td>
                <td><?= $isFull ? e($r['final_score']) : '—' ?></td>
                <td><a class="btn-link" href="?detail=<?= (int) $r['internship_id'] ?>">View</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--c-muted)">No results.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?= pagination_html($pg) ?>
</div>

<?php
layout_end();
