<?php
require_once __DIR__ . '/../../app/layout.php';
require_role('admin');

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    try {
        if ($action === 'create' || $action === 'update') {
            $sid     = post('student_id');
            $assId   = (int) post('assessor_id');
            $company = post('company_name');
            $position= post('position');
            $start   = post('start_date');
            $end     = post('end_date');

            if ($sid === '' || $assId <= 0 || $company === '') {
                throw new RuntimeException('Student, assessor and company are required.');
            }
            $datePattern = '/^\d{4}-\d{2}-\d{2}$/';
            if ($start !== '' && !preg_match($datePattern, $start)) {
                throw new RuntimeException('Start date must be in YYYY-MM-DD format.');
            }
            if ($end !== '' && !preg_match($datePattern, $end)) {
                throw new RuntimeException('End date must be in YYYY-MM-DD format.');
            }
            if ($start !== '' && $end !== '' && $end < $start) {
                throw new RuntimeException('End date cannot be before start date.');
            }

            $check = $pdo->prepare('SELECT 1 FROM `user` WHERE id = ? AND role = "assessor"');
            $check->execute([$assId]);
            if (!$check->fetchColumn()) {
                throw new RuntimeException('Selected user is not an assessor.');
            }

            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO internship (student_id, assessor_id, company_name, position, start_date, end_date)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$sid, $assId, $company, $position ?: null, $start ?: null, $end ?: null]);
                $newId = (string) $pdo->lastInsertId();
                audit('internship.create', 'internship', $newId, "Student {$sid} -> assessor #{$assId} at {$company}");
                flash('success', 'Internship created.');
            } else {
                $id = (int) post('id');

                // Prevent changing student/assessor when scores exist, to avoid misattributing grades
                $cur = $pdo->prepare(
                    'SELECT i.student_id, i.assessor_id,
                            (SELECT COUNT(*) FROM assessment_result r WHERE r.internship_id = i.id) AS graded
                     FROM internship i WHERE i.id = ?'
                );
                $cur->execute([$id]);
                $row = $cur->fetch();
                if (!$row) {
                    throw new RuntimeException('Internship not found.');
                }
                if ((int) $row['graded'] > 0
                    && ($row['student_id'] !== $sid || (int) $row['assessor_id'] !== $assId)) {
                    throw new RuntimeException(
                        'Cannot change student or assessor on an internship that already has scores. '
                        . 'Delete the internship first (this also clears its scores).'
                    );
                }

                $stmt = $pdo->prepare(
                    'UPDATE internship SET student_id=?, assessor_id=?, company_name=?, position=?, start_date=?, end_date=? WHERE id=?'
                );
                $stmt->execute([$sid, $assId, $company, $position ?: null, $start ?: null, $end ?: null, $id]);
                audit('internship.update', 'internship', (string) $id, "Updated to student {$sid}, assessor #{$assId}");
                flash('success', 'Internship updated.');
            }
        } elseif ($action === 'delete') {
            $id = (int) post('id');
            $stmt = $pdo->prepare('DELETE FROM internship WHERE id=?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Internship not found.');
            }
            audit('internship.delete', 'internship', (string) $id, 'Deleted internship and its scores');
            flash('success', 'Internship deleted.');
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (strpos($msg, '1452') !== false || strpos($msg, 'foreign key constraint fails') !== false) {
            $msg = 'Selected student or assessor does not exist.';
        }
        flash('error', 'Operation failed: ' . $msg);
    }
    redirect('admin/internships.php');
}

$students  = $pdo->query('SELECT student_id, name FROM student ORDER BY student_id')->fetchAll();
$assessors = $pdo->query('SELECT id, username, full_name FROM `user` WHERE role="assessor" ORDER BY username')->fetchAll();

$editId = (int) get('edit');
$editing = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM internship WHERE id=?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

$pg = paginate(
    $pdo,
    'SELECT COUNT(*) FROM internship',
    'SELECT i.*, s.name AS student_name, u.username AS assessor_username, u.full_name AS assessor_name,
            v.graded_count, v.final_score
     FROM internship i
     JOIN student s ON s.student_id = i.student_id
     JOIN `user` u    ON u.id         = i.assessor_id
     LEFT JOIN v_internship_total v ON v.internship_id = i.id
     ORDER BY i.id DESC',
    []
);
$rows = $pg['rows'];

layout_start('Internships');
?>

<div class="card">
    <h3 class="card-title"><?= $editing ? 'Edit Internship' : 'Add Internship' ?></h3>
    <form method="post" data-validate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>
        <div class="form-grid">
            <div class="field">
                <label>Student</label>
                <select name="student_id" required>
                    <option value="">-- select --</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?= e($s['student_id']) ?>"
                            <?= ($editing['student_id'] ?? '') === $s['student_id'] ? 'selected' : '' ?>>
                            <?= e($s['student_id'] . ' — ' . $s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Assessor</label>
                <select name="assessor_id" required>
                    <option value="">-- select --</option>
                    <?php foreach ($assessors as $a): ?>
                        <option value="<?= (int) $a['id'] ?>"
                            <?= ((int) ($editing['assessor_id'] ?? 0)) === (int) $a['id'] ? 'selected' : '' ?>>
                            <?= e($a['username'] . ' — ' . $a['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Company</label>
                <input name="company_name" required maxlength="150"
                       value="<?= e($editing['company_name'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Position</label>
                <input name="position" maxlength="100"
                       value="<?= e($editing['position'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Start Date</label>
                <input name="start_date" type="text" placeholder="yyyy-mm-dd" class="datepicker" maxlength="10"
                       value="<?= e($editing['start_date'] ?? '') ?>">
            </div>
            <div class="field">
                <label>End Date</label>
                <input name="end_date" type="text" placeholder="yyyy-mm-dd" class="datepicker" maxlength="10"
                       value="<?= e($editing['end_date'] ?? '') ?>">
            </div>
        </div>
        <div class="actions">
            <button class="btn"><?= $editing ? 'Update' : 'Create' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="<?= e(url('admin/internships.php')) ?>">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h3 class="card-title">Internship List</h3>
    <table class="data">
        <thead>
        <tr>
            <th>#</th><th>Student</th><th>Assessor</th><th>Company</th>
            <th>Period</th><th>Status</th><th>Final</th><th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <?php
                $graded = (int) ($r['graded_count'] ?? 0);
                $isFull = $graded === 8;
            ?>
            <tr>
                <td>#<?= (int) $r['id'] ?></td>
                <td><?= e($r['student_id']) ?> — <?= e($r['student_name']) ?></td>
                <td><?= e($r['assessor_username']) ?></td>
                <td><?= e($r['company_name']) ?></td>
                <td>
                    <?= e($r['start_date'] ?? '—') ?> → <?= e($r['end_date'] ?? '—') ?>
                </td>
                <td>
                    <?php if ($isFull): ?>
                        <span class="badge badge-success">Graded</span>
                    <?php elseif ($graded > 0): ?>
                        <span class="badge badge-warning">Partial (<?= $graded ?>/8)</span>
                    <?php else: ?>
                        <span class="badge badge-muted">Pending</span>
                    <?php endif; ?>
                </td>
                <td><?= $isFull ? e($r['final_score']) : '—' ?></td>
                <td>
                    <a class="btn-link" href="?edit=<?= (int) $r['id'] ?>">Edit</a>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn-link" data-confirm="Delete internship #<?= (int) $r['id'] ?>? Its scores will be removed too.">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="8" style="text-align:center;color:var(--c-muted)">No internships yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?= pagination_html($pg) ?>
</div>

<?php
layout_end();
