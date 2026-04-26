<?php
require_once __DIR__ . '/../app/layout.php';
require_login();

$user = current_user();
$pdo  = db();

if ($user['role'] === 'admin') {
    $stats = [
        'students'      => (int) $pdo->query('SELECT COUNT(*) FROM student')->fetchColumn(),
        'assessors'     => (int) $pdo->query("SELECT COUNT(*) FROM `user` WHERE role = 'assessor'")->fetchColumn(),
        'internships'   => (int) $pdo->query('SELECT COUNT(*) FROM internship')->fetchColumn(),
        'graded'        => (int) $pdo->query('SELECT COUNT(*) FROM v_internship_total WHERE graded_count = 8')->fetchColumn(),
    ];
} else {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS total,
                SUM(CASE WHEN v.graded_count = 8 THEN 1 ELSE 0 END) AS graded
         FROM internship i
         LEFT JOIN v_internship_total v ON v.internship_id = i.id
         WHERE i.assessor_id = ?'
    );
    $stmt->execute([$user['id']]);
    $row     = $stmt->fetch();
    $total   = (int) ($row['total']  ?? 0);
    $graded  = (int) ($row['graded'] ?? 0);
    $stats = [
        'assigned' => $total,
        'graded'   => $graded,
        'pending'  => $total - $graded,
    ];
}

layout_start('Dashboard');
?>

<div class="card hero-card">
    <h2 class="card-title">Welcome, <?= e($user['name']) ?></h2>
    <p>Signed in as <strong><?= e($user['username']) ?></strong> with role
        <span class="badge badge-muted"><?= e($user['role']) ?></span>.</p>
</div>

<?php if ($user['role'] === 'admin'): ?>
    <div class="card">
        <h3 class="card-title">System Overview</h3>
        <p class="section-kicker">Live summary of records and completed grading work.</p>
        <div class="stat-grid">
            <div class="stat-card"><div class="stat-label">Students</div><div class="stat-value"><?= $stats['students'] ?></div></div>
            <div class="stat-card"><div class="stat-label">Assessors</div><div class="stat-value"><?= $stats['assessors'] ?></div></div>
            <div class="stat-card"><div class="stat-label">Internships</div><div class="stat-value"><?= $stats['internships'] ?></div></div>
            <div class="stat-card"><div class="stat-label">Fully Graded</div><div class="stat-value"><?= $stats['graded'] ?></div></div>
        </div>
    </div>
    <div class="card">
        <h3 class="card-title">Quick Actions</h3>
        <div class="actions">
            <a class="btn" href="<?= e(url('admin/students.php')) ?>">Manage Students</a>
            <a class="btn" href="<?= e(url('admin/assessors.php')) ?>">Manage Assessors</a>
            <a class="btn" href="<?= e(url('admin/internships.php')) ?>">Manage Internships</a>
            <a class="btn btn-secondary" href="<?= e(url('admin/results.php')) ?>">View All Results</a>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <h3 class="card-title">My Assignments</h3>
        <p class="section-kicker">Your current assessment workload.</p>
        <div class="stat-grid">
            <div class="stat-card"><div class="stat-label">Assigned</div><div class="stat-value"><?= $stats['assigned'] ?></div></div>
            <div class="stat-card"><div class="stat-label">Graded</div><div class="stat-value"><?= $stats['graded'] ?></div></div>
            <div class="stat-card"><div class="stat-label">Pending</div><div class="stat-value"><?= $stats['pending'] ?></div></div>
        </div>
        <div class="actions">
            <a class="btn" href="<?= e(url('assessor/my_students.php')) ?>">Go to My Students</a>
            <a class="btn btn-secondary" href="<?= e(url('assessor/results.php')) ?>">View My Results</a>
        </div>
    </div>
<?php endif; ?>

<?php
layout_end();
