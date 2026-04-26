<?php
require_once __DIR__ . '/../../app/layout.php';
require_role('admin');

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    try {
        if ($action === 'create') {
            $sid = post('student_id');
            $name = post('name');
            $prog = post('programme');
            $email = post('email');

            if ($sid === '' || $name === '' || $prog === '') {
                throw new RuntimeException('Student ID, name and programme are required.');
            }
            if (!preg_match('/^[A-Za-z0-9-]{3,20}$/', $sid)) {
                throw new RuntimeException('Student ID must be 3-20 characters of letters, digits or hyphens.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Invalid email format.');
            }

            $stmt = $pdo->prepare('INSERT INTO student (student_id, name, programme, email) VALUES (?, ?, ?, ?)');
            $stmt->execute([$sid, $name, $prog, $email ?: null]);
            audit('student.create', 'student', $sid, "Added {$name} ({$prog})");
            flash('success', 'Student added.');
        } elseif ($action === 'update') {
            $sid = post('student_id');
            $name = post('name');
            $prog = post('programme');
            $email = post('email');

            if ($name === '' || $prog === '') {
                throw new RuntimeException('Name and programme are required.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Invalid email format.');
            }
            $check = $pdo->prepare('SELECT 1 FROM student WHERE student_id=?');
            $check->execute([$sid]);
            if (!$check->fetchColumn()) {
                throw new RuntimeException('Student not found.');
            }
            $stmt = $pdo->prepare('UPDATE student SET name=?, programme=?, email=? WHERE student_id=?');
            $stmt->execute([$name, $prog, $email ?: null, $sid]);
            audit('student.update', 'student', $sid, "Updated {$name}");
            flash('success', 'Student updated.');
        } elseif ($action === 'delete') {
            $sid = post('student_id');
            $stmt = $pdo->prepare('DELETE FROM student WHERE student_id=?');
            $stmt->execute([$sid]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Student not found.');
            }
            audit('student.delete', 'student', $sid, "Deleted student");
            flash('success', 'Student deleted.');
        } elseif ($action === 'import_csv') {
            // CSV bulk import: column order student_id, name, programme, email
            // First row can be a header (auto-detected and skipped), max 500KB
            if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Please choose a CSV file to upload.');
            }
            if ($_FILES['csv_file']['size'] > 500 * 1024) {
                throw new RuntimeException('CSV file is too large (max 500 KB).');
            }
            $fh = fopen($_FILES['csv_file']['tmp_name'], 'r');
            if (!$fh) {
                throw new RuntimeException('Failed to read uploaded file.');
            }
            $imported = 0;
            $skipped  = 0;
            $errors   = [];
            $lineNo   = 0;
            $normalizeHeader = static function (?string $value): string {
                return trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', (string) $value)), '_');
            };
            $stmt = $pdo->prepare('INSERT INTO student (student_id, name, programme, email) VALUES (?, ?, ?, ?)');
            $pdo->beginTransaction();
            try {
                while (($row = fgetcsv($fh)) !== false) {
                    $lineNo++;
                    if (!$row || count($row) < 3) { continue; }
                    $sid = trim($row[0] ?? '');
                    $sid = preg_replace('/^\xEF\xBB\xBF/', '', $sid) ?? $sid;
                    $nm  = trim($row[1] ?? '');
                    $pg  = trim($row[2] ?? '');
                    $em  = trim($row[3] ?? '');
                    $isHeader = $lineNo === 1
                        && $normalizeHeader($sid) === 'student_id'
                        && $normalizeHeader($nm) === 'name'
                        && $normalizeHeader($pg) === 'programme'
                        && ($em === '' || $normalizeHeader($em) === 'email');
                    if ($isHeader) { continue; }
                    if ($sid === '' || $nm === '' || $pg === '') {
                        $errors[] = "Line {$lineNo}: missing required fields";
                        continue;
                    }
                    if (!preg_match('/^[A-Za-z0-9-]{3,20}$/', $sid)) {
                        $errors[] = "Line {$lineNo}: invalid student ID '{$sid}'";
                        continue;
                    }
                    if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Line {$lineNo}: invalid email";
                        continue;
                    }
                    try {
                        $stmt->execute([$sid, $nm, $pg, $em ?: null]);
                        $imported++;
                    } catch (PDOException $e) {
                        // Only Duplicate (1062) silently skipped; other errors must abort the transaction
                        // Prevent deadlock / connection lost from leaving the transaction in an aborted state
                        if (str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), '1062')) {
                            $skipped++;
                        } else {
                            throw $e;
                        }
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            } finally {
                fclose($fh);
            }
            audit('student.import_csv', 'student', null, "Imported {$imported}, skipped {$skipped}, errors " . count($errors));
            $msg = "Import done: {$imported} added, {$skipped} duplicates skipped";
            if ($errors) {
                $msg .= ', ' . count($errors) . ' errors (' . implode('; ', array_slice($errors, 0, 3)) . ')';
                flash('error', $msg);
            } else {
                flash('success', $msg . '.');
            }
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (strpos($msg, 'Duplicate') !== false || strpos($msg, '1062') !== false) {
            $msg = 'Student ID already exists.';
        } elseif (strpos($msg, '1451') !== false || strpos($msg, 'foreign key') !== false) {
            $msg = 'Cannot delete: this student still has internship records.';
        }
        flash('error', 'Operation failed: ' . $msg);
    }
    redirect('admin/students.php');
}

$q = get('q');
if ($q !== '') {
    $countSql = 'SELECT COUNT(*) FROM student WHERE student_id LIKE ? OR name LIKE ?';
    $dataSql  = 'SELECT * FROM student WHERE student_id LIKE ? OR name LIKE ? ORDER BY student_id';
    $params   = ['%' . $q . '%', '%' . $q . '%'];
} else {
    $countSql = 'SELECT COUNT(*) FROM student';
    $dataSql  = 'SELECT * FROM student ORDER BY student_id';
    $params   = [];
}
$pg = paginate($pdo, $countSql, $dataSql, $params);
$students = $pg['rows'];

$editId = get('edit');
$editing = null;
if ($editId !== '') {
    $stmt = $pdo->prepare('SELECT * FROM student WHERE student_id=?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

layout_start('Students');
?>

<div class="card">
    <h3 class="card-title"><?= $editing ? 'Edit Student' : 'Add Student' ?></h3>
    <form method="post" data-validate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
        <div class="form-grid">
            <div class="field">
                <label>Student ID</label>
                <input name="student_id" required maxlength="20" pattern="[A-Za-z0-9-]{3,20}"
                       value="<?= e($editing['student_id'] ?? '') ?>"
                       <?= $editing ? 'readonly' : '' ?>>
            </div>
            <div class="field">
                <label>Name</label>
                <input name="name" required maxlength="100" value="<?= e($editing['name'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Programme</label>
                <input name="programme" required maxlength="100" value="<?= e($editing['programme'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Email</label>
                <input name="email" type="email" maxlength="100" value="<?= e($editing['email'] ?? '') ?>">
            </div>
        </div>
        <div class="actions">
            <button class="btn"><?= $editing ? 'Update' : 'Create' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="<?= e(url('admin/students.php')) ?>">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if (!$editing): ?>
<div class="card">
    <h3 class="card-title">Bulk Import (CSV)</h3>
    <p style="color:var(--c-muted);margin-top:-8px">
        Upload a CSV file with columns: <code>student_id, name, programme, email</code>.
        First row may be a header (auto-detected). Duplicates are skipped silently. Max 500 KB.
    </p>
    <form method="post" enctype="multipart/form-data" id="csvForm" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="import_csv">
        <div class="actions" style="align-items:center;gap:12px">
            <input type="file" name="csv_file" id="csvFile" accept=".csv,text/csv"
                   style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);opacity:0">
            <label for="csvFile" class="btn btn-secondary" style="cursor:pointer">Choose File</label>
            <span id="csvFileName" style="color:var(--c-muted)">No file chosen</span>
            <button class="btn">Import CSV</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h3 class="card-title">Student List</h3>
    <form class="searchbar" method="get">
        <input name="q" placeholder="Search by ID or name" value="<?= e($q) ?>">
        <button class="btn">Search</button>
        <?php if ($q !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/students.php')) ?>">Clear</a>
        <?php endif; ?>
    </form>

    <table class="data">
        <thead>
        <tr>
            <th>Student ID</th><th>Name</th><th>Programme</th><th>Email</th><th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($students as $s): ?>
            <tr>
                <td><?= e($s['student_id']) ?></td>
                <td><?= e($s['name']) ?></td>
                <td><?= e($s['programme']) ?></td>
                <td><?= e($s['email']) ?></td>
                <td>
                    <a class="btn-link" href="?edit=<?= urlencode($s['student_id']) ?>">Edit</a>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="student_id" value="<?= e($s['student_id']) ?>">
                        <button class="btn-link" data-confirm="Delete student <?= e($s['student_id']) ?>?">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$students): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--c-muted)">No students found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?= pagination_html($pg) ?>
</div>

<?php
layout_end();
