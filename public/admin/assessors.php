<?php
require_once __DIR__ . '/../../app/layout.php';
require_role('admin');

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    try {
        if ($action === 'create') {
            $username = post('username');
            $password = post('password');
            $name     = post('full_name');
            $email    = post('email');

            if ($username === '' || $password === '' || $name === '') {
                throw new RuntimeException('Username, password and name are required.');
            }
            if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
                throw new RuntimeException('Username must be 3-50 alphanumeric / underscore characters.');
            }
            if (strlen($password) < 6) {
                throw new RuntimeException('Password must be at least 6 characters.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Invalid email format.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO `user` (username, password_hash, role, full_name, email)
                 VALUES (?, ?, "assessor", ?, ?)'
            );
            $stmt->execute([$username, password_hash($password, PASSWORD_BCRYPT), $name, $email ?: null]);
            audit('assessor.create', 'user', (string) $pdo->lastInsertId(), "Created {$username} ({$name})");
            flash('success', 'Assessor account created.');
        } elseif ($action === 'update') {
            $id    = (int) post('id');
            $name  = post('full_name');
            $email = post('email');
            $pwd   = post('password');

            if ($name === '') {
                throw new RuntimeException('Name is required.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Invalid email format.');
            }
            $check = $pdo->prepare('SELECT 1 FROM `user` WHERE id=? AND role="assessor"');
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                throw new RuntimeException('Assessor not found.');
            }

            if ($pwd !== '') {
                if (strlen($pwd) < 6) {
                    throw new RuntimeException('Password must be at least 6 characters.');
                }
                $stmt = $pdo->prepare('UPDATE `user` SET full_name=?, email=?, password_hash=? WHERE id=? AND role="assessor"');
                $stmt->execute([$name, $email ?: null, password_hash($pwd, PASSWORD_BCRYPT), $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE `user` SET full_name=?, email=? WHERE id=? AND role="assessor"');
                $stmt->execute([$name, $email ?: null, $id]);
            }
            audit('assessor.update', 'user', (string) $id, $pwd !== '' ? 'Updated profile + password' : 'Updated profile');
            flash('success', 'Assessor updated.');
        } elseif ($action === 'delete') {
            $id = (int) post('id');
            $stmt = $pdo->prepare('DELETE FROM `user` WHERE id=? AND role="assessor"');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Assessor not found.');
            }
            audit('assessor.delete', 'user', (string) $id, 'Deleted assessor');
            flash('success', 'Assessor deleted.');
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (strpos($msg, 'Duplicate') !== false || strpos($msg, '1062') !== false) {
            $msg = 'Username already exists.';
        } elseif (strpos($msg, '1451') !== false || strpos($msg, 'foreign key') !== false) {
            $msg = 'Cannot delete: this assessor still has assigned internships.';
        }
        flash('error', 'Operation failed: ' . $msg);
    }
    redirect('admin/assessors.php');
}

$pg = paginate(
    $pdo,
    'SELECT COUNT(*) FROM `user` WHERE role = "assessor"',
    'SELECT u.*,
            (SELECT COUNT(*) FROM internship i WHERE i.assessor_id = u.id) AS assigned_count
     FROM `user` u WHERE role = "assessor" ORDER BY username',
    []
);
$assessors = $pg['rows'];

$editId = (int) get('edit');
$editing = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM `user` WHERE id=? AND role="assessor"');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

layout_start('Assessors');
?>

<div class="card">
    <h3 class="card-title"><?= $editing ? 'Edit Assessor' : 'Add Assessor' ?></h3>
    <form method="post" data-validate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>
        <div class="form-grid">
            <div class="field">
                <label>Username</label>
                <input name="username" maxlength="50" pattern="[A-Za-z0-9_]{3,50}"
                       value="<?= e($editing['username'] ?? '') ?>"
                       <?= $editing ? 'readonly' : 'required' ?>>
            </div>
            <div class="field">
                <label>Password <?= $editing ? '(leave blank to keep)' : '' ?></label>
                <input name="password" type="password" minlength="6" maxlength="100"
                       <?= $editing ? '' : 'required' ?>>
            </div>
            <div class="field">
                <label>Full Name</label>
                <input name="full_name" required maxlength="100"
                       value="<?= e($editing['full_name'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Email</label>
                <input name="email" type="email" maxlength="100"
                       value="<?= e($editing['email'] ?? '') ?>">
            </div>
        </div>
        <div class="actions">
            <button class="btn"><?= $editing ? 'Update' : 'Create' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="<?= e(url('admin/assessors.php')) ?>">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h3 class="card-title">Assessor List</h3>
    <table class="data">
        <thead>
        <tr><th>Username</th><th>Name</th><th>Email</th><th>Assigned</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($assessors as $a): ?>
            <tr>
                <td><?= e($a['username']) ?></td>
                <td><?= e($a['full_name']) ?></td>
                <td><?= e($a['email']) ?></td>
                <td><?= (int) $a['assigned_count'] ?></td>
                <td>
                    <a class="btn-link" href="?edit=<?= (int) $a['id'] ?>">Edit</a>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button class="btn-link" data-confirm="Delete assessor <?= e($a['username']) ?>?">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$assessors): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--c-muted)">No assessors yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?= pagination_html($pg) ?>
</div>

<?php
layout_end();
