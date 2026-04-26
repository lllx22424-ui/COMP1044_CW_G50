<?php
require_once __DIR__ . '/../../app/layout.php';
require_role('assessor');

$user = current_user();
$pdo  = db();

$internshipId = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? post('internship_id') : get('internship_id'));
if ($internshipId <= 0) {
    flash('error', 'Missing internship id.');
    redirect('assessor/my_students.php');
}

$stmt = $pdo->prepare(
    'SELECT i.*, s.name AS student_name, s.programme
     FROM internship i
     JOIN student s ON s.student_id = i.student_id
     WHERE i.id = ? AND i.assessor_id = ?'
);
$stmt->execute([$internshipId, $user['id']]);
$internship = $stmt->fetch();

if (!$internship) {
    flash('error', 'Internship not found or not assigned to you.');
    redirect('assessor/my_students.php');
}

$criteria = $pdo->query('SELECT * FROM assessment_criterion ORDER BY sort_order')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    try {
        $pdo->beginTransaction();
        $upsert = $pdo->prepare(
            'INSERT INTO assessment_result (internship_id, criterion_code, score, comment)
             VALUES (?, ?, ?, ?) AS new
             ON DUPLICATE KEY UPDATE score = new.score, comment = new.comment'
        );
        $delete = $pdo->prepare(
            'DELETE FROM assessment_result WHERE internship_id = ? AND criterion_code = ?'
        );

        foreach ($criteria as $c) {
            $code   = $c['code'];
            $rawSc  = post('score_' . $code);
            $cmt    = post('comment_' . $code);

            // empty input means "clear this score" - remove existing row
            if ($rawSc === '') {
                $delete->execute([$internshipId, $code]);
                continue;
            }
            if (!is_numeric($rawSc)) {
                throw new RuntimeException('Score for ' . $code . ' must be numeric.');
            }
            $score = (float) $rawSc;
            if ($score < 0 || $score > 100) {
                throw new RuntimeException('Score for ' . $code . ' must be between 0 and 100.');
            }
            $upsert->execute([$internshipId, $code, $score, $cmt ?: null]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Save failed: ' . $e->getMessage());
        redirect('assessor/grade.php?internship_id=' . $internshipId);
    }

    $detail = '0/8 graded, total —';
    try {
        $totalStmt = $pdo->prepare('SELECT graded_count, final_score FROM v_internship_total WHERE internship_id = ?');
        $totalStmt->execute([$internshipId]);
        $tot = $totalStmt->fetch() ?: ['graded_count' => 0, 'final_score' => null];
        $detail = sprintf(
            '%d/8 graded, total %s',
            (int) $tot['graded_count'],
            $tot['final_score'] ?? '—'
        );
    } catch (Throwable $e) {
    }
    audit('marks.save', 'internship', (string) $internshipId, $detail);

    flash('success', 'Marks saved.');
    redirect('assessor/grade.php?internship_id=' . $internshipId);
}

$stmt = $pdo->prepare('SELECT criterion_code, score, comment FROM assessment_result WHERE internship_id = ?');
$stmt->execute([$internshipId]);
$existing = [];
foreach ($stmt->fetchAll() as $r) {
    $existing[$r['criterion_code']] = $r;
}

layout_start('Grade Internship');
?>

<div class="card">
    <h3 class="card-title">
        Internship #<?= (int) $internship['id'] ?> — <?= e($internship['student_name']) ?>
    </h3>
    <p>
        <strong>Student ID:</strong> <?= e($internship['student_id']) ?> ·
        <strong>Programme:</strong> <?= e($internship['programme']) ?> ·
        <strong>Company:</strong> <?= e($internship['company_name']) ?>
    </p>
</div>

<form id="grade-form" method="post" data-validate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="internship_id" value="<?= (int) $internshipId ?>">

    <div class="card">
        <h3 class="card-title">Assessment Criteria (weights are fixed)</h3>
        <table class="data">
            <thead>
            <tr><th>Code</th><th>Criterion</th><th>Weight</th><th>Score (0-100)</th><th>Comment</th></tr>
            </thead>
            <tbody>
            <?php foreach ($criteria as $c): ?>
                <?php
                    $row   = $existing[$c['code']] ?? null;
                    $score = $row['score']   ?? '';
                    $cmt   = $row['comment'] ?? '';
                ?>
                <tr>
                    <td><strong><?= e($c['code']) ?></strong></td>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['weight']) ?>%</td>
                    <td>
                        <input class="score-input" type="number" step="0.01" min="0" max="100"
                               name="score_<?= e($c['code']) ?>"
                               data-weight="<?= e($c['weight']) ?>"
                               value="<?= e($score) ?>">
                    </td>
                    <td>
                        <input style="width:100%" type="text" maxlength="500"
                               name="comment_<?= e($c['code']) ?>"
                               value="<?= e($cmt) ?>"
                               placeholder="Optional comment">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div id="total-preview" class="total-preview">Live total: <strong>—</strong></div>
        <div class="actions">
            <button class="btn">Save Marks</button>
            <a class="btn btn-secondary" href="<?= e(url('assessor/my_students.php')) ?>">Back</a>
        </div>
    </div>
</form>

<?php
layout_end();
