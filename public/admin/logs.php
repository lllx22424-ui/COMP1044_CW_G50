<?php
require_once __DIR__ . '/../../app/layout.php';
require_role('admin');

$pdo = db();

$action = get('action');
$user   = get('user');

$countSql = 'SELECT COUNT(*) FROM audit_log WHERE 1=1';
$dataSql  = 'SELECT * FROM audit_log WHERE 1=1';
$params = [];
if ($action !== '') {
    $countSql .= ' AND action = ?';
    $dataSql  .= ' AND action = ?';
    $params[] = $action;
}
if ($user !== '') {
    $countSql .= ' AND username LIKE ?';
    $dataSql  .= ' AND username LIKE ?';
    $params[] = '%' . $user . '%';
}
$dataSql .= ' ORDER BY id DESC';

$pg = paginate($pdo, $countSql, $dataSql, $params, 30);
$logs = $pg['rows'];

$actions = $pdo->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);

layout_start('Audit Logs');
?>

<div class="card">
    <h3 class="card-title">Operation Audit Trail</h3>
    <p style="color:var(--c-muted);margin-top:-8px">
        Append-only log of admin operations and login events.
    </p>
    <form class="searchbar" method="get">
        <input name="user" placeholder="Filter by username" value="<?= e($user) ?>">
        <select name="action">
            <option value="">All actions</option>
            <?php foreach ($actions as $a): ?>
                <option value="<?= e($a) ?>" <?= $action === $a ? 'selected' : '' ?>><?= e($a) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Filter</button>
        <?php if ($action !== '' || $user !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/logs.php')) ?>">Clear</a>
        <?php endif; ?>
    </form>

    <table class="data">
        <thead>
        <tr>
            <th>Time</th><th>User</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td style="white-space:nowrap"><?= e($log['created_at']) ?></td>
                <td><?= e($log['username']) ?></td>
                <td><span class="badge badge-muted"><?= e($log['action']) ?></span></td>
                <td>
                    <?php if ($log['target_type']): ?>
                        <?= e($log['target_type']) ?>
                        <?php if ($log['target_id']): ?>
                            #<?= e($log['target_id']) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
                <td><?= e($log['details'] ?? '') ?></td>
                <td style="color:var(--c-muted);font-size:0.85em"><?= e($log['ip_address'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--c-muted)">No log entries.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?= pagination_html($pg) ?>
</div>

<?php
layout_end();
