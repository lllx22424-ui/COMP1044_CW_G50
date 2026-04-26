<?php
require_once __DIR__ . '/../../app/layout.php';
require_role('admin');

$pdo = db();

$q      = get('q');
$status = get('status');

$sql = 'SELECT i.id AS internship_id, i.student_id, s.name AS student_name, s.programme,
               u.username AS assessor_username, u.full_name AS assessor_name,
               i.company_name, v.graded_count, v.final_score
        FROM internship i
        JOIN student s ON s.student_id = i.student_id
        JOIN `user` u    ON u.id         = i.assessor_id
        LEFT JOIN v_internship_total v ON v.internship_id = i.id
        WHERE 1=1';
$countBase = 'FROM internship i
        JOIN student s ON s.student_id = i.student_id
        JOIN `user` u    ON u.id         = i.assessor_id
        LEFT JOIN v_internship_total v ON v.internship_id = i.id
        WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (i.student_id LIKE ? OR s.name LIKE ?)';
    $countBase .= ' AND (i.student_id LIKE ? OR s.name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

if ($status === 'graded') {
    $sql .= ' AND v.graded_count = 8';
    $countBase .= ' AND v.graded_count = 8';
} elseif ($status === 'pending') {
    $sql .= ' AND (v.graded_count IS NULL OR v.graded_count < 8)';
    $countBase .= ' AND (v.graded_count IS NULL OR v.graded_count < 8)';
}

$sql .= ' ORDER BY i.id DESC';

$pg = paginate($pdo, 'SELECT COUNT(*) ' . $countBase, $sql, $params);
$rows = $pg['rows'];

$detailId = (int) get('detail');
$detail = null;
$detailRows = [];
if ($detailId > 0) {
    $stmt = $pdo->prepare(
        'SELECT i.*, s.name AS student_name, s.programme, u.username AS assessor_username, u.full_name AS assessor_name,
                v.graded_count, v.final_score
         FROM internship i
         JOIN student s ON s.student_id = i.student_id
         JOIN `user` u    ON u.id = i.assessor_id
         LEFT JOIN v_internship_total v ON v.internship_id = i.id
         WHERE i.id=?'
    );
    $stmt->execute([$detailId]);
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

// Bar chart data: all fully graded internships (not limited by pagination)
$chartBars = [];
$chartAllSql = 'SELECT i.student_id, s.name AS student_name, v.final_score
        FROM internship i
        JOIN student s ON s.student_id = i.student_id
        JOIN `user` u    ON u.id = i.assessor_id
        LEFT JOIN v_internship_total v ON v.internship_id = i.id
        WHERE v.graded_count = 8';
$chartParams = [];
if ($q !== '') {
    $chartAllSql .= ' AND (i.student_id LIKE ? OR s.name LIKE ?)';
    $chartParams[] = '%' . $q . '%';
    $chartParams[] = '%' . $q . '%';
}
$chartAllSql .= ' ORDER BY v.final_score DESC';
$chartStmt = $pdo->prepare($chartAllSql);
$chartStmt->execute($chartParams);
foreach ($chartStmt->fetchAll() as $r) {
    $chartBars[] = [
        'label' => $r['student_id'] . ' ' . $r['student_name'],
        'score' => (float) $r['final_score'],
    ];
}

// Radar chart data for detail page: 8 criterion scores
$chartRadar = null;
if ($detail && (int) $detail['graded_count'] === 8) {
    $labels = [];
    $scores = [];
    foreach ($detailRows as $d) {
        $labels[] = $d['code'] . ' (' . $d['weight'] . '%)';
        $scores[] = (float) $d['score'];
    }
    $chartRadar = ['labels' => $labels, 'scores' => $scores];
}

// JSON escape flags: prevent student names containing </script> from breaking script blocks
const CHART_JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

layout_start('All Results');
?>

<?php if ($detail): ?>
    <div class="card">
        <h3 class="card-title">
            Internship #<?= (int) $detail['id'] ?> — <?= e($detail['student_name']) ?>
            (<?= e($detail['student_id']) ?>)
        </h3>
        <p>
            <strong>Programme:</strong> <?= e($detail['programme']) ?> ·
            <strong>Company:</strong> <?= e($detail['company_name']) ?> ·
            <strong>Assessor:</strong> <?= e($detail['assessor_name']) ?>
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
        <?php if ($chartRadar): ?>
            <div class="chart-panel chart-narrow">
                <canvas id="radarChart" height="300"></canvas>
            </div>
        <?php endif; ?>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= e(url('admin/results.php')) ?>">Back to list</a>
        </div>
    </div>
<?php endif; ?>

<?php if (!$detail && $chartBars): ?>
    <div class="card">
        <h3 class="card-title">Final Score Trend</h3>
        <p class="section-kicker">
            Line chart of fully-graded internships, sorted by final score.
        </p>
        <div class="chart-panel">
            <canvas id="barChart" height="120"></canvas>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h3 class="card-title">Results — Search & Filter</h3>
    <form class="searchbar" method="get">
        <input name="q" placeholder="Search by student ID or name" value="<?= e($q) ?>">
        <select name="status">
            <option value="">All statuses</option>
            <option value="graded"  <?= $status === 'graded'  ? 'selected' : '' ?>>Fully graded</option>
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
        </select>
        <button class="btn">Apply</button>
        <?php if ($q !== '' || $status !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/results.php')) ?>">Clear</a>
        <?php endif; ?>
    </form>

    <table class="data">
        <thead>
        <tr>
            <th>#</th><th>Student</th><th>Programme</th><th>Company</th>
            <th>Assessor</th><th>Status</th><th>Final</th><th></th>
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
                <td><?= e($r['assessor_username']) ?></td>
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
            <tr><td colspan="8" style="text-align:center;color:var(--c-muted)">No matching results.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?= pagination_html($pg) ?>
</div>

<?php if ($chartBars || $chartRadar): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script>
(function () {
    Chart.register(ChartDataLabels);
    const bars  = <?= json_encode($chartBars, CHART_JSON_FLAGS) ?>;
    const radar = <?= json_encode($chartRadar, CHART_JSON_FLAGS) ?>;

    if (bars && bars.length && document.getElementById('barChart')) {
        const ctx = document.getElementById('barChart').getContext('2d');
        const grad = ctx.createLinearGradient(0, 0, 0, 320);
        grad.addColorStop(0,   'rgba(22,163,74,.35)');
        grad.addColorStop(1,   'rgba(22,163,74,.02)');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: bars.map(b => b.label),
                datasets: [{
                    label: 'Final Score',
                    data: bars.map(b => b.score),
                    backgroundColor: grad,
                    borderColor: '#16a34a',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#16a34a',
                    pointBorderColor: '#0f172a',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    pointHoverBackgroundColor: '#4ade80',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                layout: { padding: { top: 28 } },
                scales: {
                    y: {
                        beginAtZero: false,
                        min: 0,
                        max: 100,
                        grid: { color: 'rgba(15,23,42,.08)' },
                        ticks: { color: '#64748b', stepSize: 20 },
                        title: { display: true, text: 'Score / 100', color: '#64748b', font: { size: 11 } }
                    },
                    x: {
                        grid: { color: 'rgba(15,23,42,.05)' },
                        ticks: { color: '#64748b', maxRotation: 30 }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        borderColor: 'rgba(22,163,74,.3)',
                        borderWidth: 1,
                        titleColor: '#f8fafc',
                        bodyColor: '#86efac',
                        padding: 10,
                        callbacks: {
                            label: c => ' Score: ' + c.parsed.y.toFixed(2)
                        }
                    },
                    datalabels: {
                        align: 'top',
                        anchor: 'end',
                        color: '#86efac',
                        font: { size: 12, weight: '700' },
                        formatter: v => v.toFixed(1)
                    }
                }
            }
        });
    }

    if (radar && document.getElementById('radarChart')) {
        new Chart(document.getElementById('radarChart'), {
            type: 'radar',
            data: {
                labels: radar.labels,
                datasets: [{
                    label: 'Score',
                    data: radar.scores,
                    backgroundColor: 'rgba(22, 163, 74, .20)',
                    borderColor: 'rgba(134, 239, 172, 1)',
                    pointBackgroundColor: 'rgba(134, 239, 172, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                scales: {
                    r: {
                        suggestedMin: 0,
                        suggestedMax: 100,
                        grid: { color: 'rgba(15, 23, 42, .10)' },
                        angleLines: { color: 'rgba(15, 23, 42, .10)' },
                        pointLabels: { color: '#374151' },
                        ticks: { color: '#64748b', backdropColor: 'transparent' }
                    }
                },
                plugins: { legend: { display: false }, datalabels: { display: false } }
            }
        });
    }
})();
</script>
<?php endif; ?>

<?php
layout_end();
