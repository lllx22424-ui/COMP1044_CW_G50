<?php
/**
 * Shared HTML layout. Call layout_start() at the top of a page,
 * write the body content, then call layout_end().
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/audit.php';

function layout_start(string $title): void
{
    $user = current_user();
    $css  = url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/../public/assets/css/style.css');
    $home = url('dashboard.php');
    $currentPage = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | IRMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/air-datepicker@3.5.3/air-datepicker.css">
    <link rel="stylesheet" href="<?= e($css) ?>">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= e($home) ?>" aria-label="IRMS dashboard">IRMS</a>
        <?php if ($user): ?>
            <nav class="mainnav" aria-label="Primary navigation">
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin/students.php')) ?>" class="<?= $currentPage === 'students.php' ? 'active' : '' ?>">Students</a>
                    <a href="<?= e(url('admin/assessors.php')) ?>" class="<?= $currentPage === 'assessors.php' ? 'active' : '' ?>">Assessors</a>
                    <a href="<?= e(url('admin/internships.php')) ?>" class="<?= $currentPage === 'internships.php' ? 'active' : '' ?>">Internships</a>
                    <a href="<?= e(url('admin/results.php')) ?>" class="<?= $currentPage === 'results.php' ? 'active' : '' ?>">Results</a>
                    <a href="<?= e(url('admin/logs.php')) ?>" class="<?= $currentPage === 'logs.php' ? 'active' : '' ?>">Logs</a>
                <?php else: ?>
                    <a href="<?= e(url('assessor/my_students.php')) ?>" class="<?= $currentPage === 'my_students.php' ? 'active' : '' ?>">My Students</a>
                    <a href="<?= e(url('assessor/results.php')) ?>" class="<?= $currentPage === 'results.php' ? 'active' : '' ?>">My Results</a>
                <?php endif; ?>
            </nav>
            <div class="userbox">
                <span><?= e($user['name']) ?> · <?= e($user['role']) ?></span>
                <form method="post" action="<?= e(url('logout.php')) ?>" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <button type="submit" class="btn-link">Logout</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
<main class="container">
    <h1 class="page-title"><?= e($title) ?></h1>
    <?php foreach (flash_pull() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
    <?php
}

function layout_end(): void
{
    $js = url('assets/js/main.js') . '?v=' . filemtime(__DIR__ . '/../public/assets/js/main.js');
    ?>
</main>
<footer class="footer">COMP1044 Internship Result Management System</footer>
<script src="https://cdn.jsdelivr.net/npm/air-datepicker@3.5.3/air-datepicker.js"></script>
<script>
(function() {
    var locale = {
        days: ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
        daysShort: ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'],
        daysMin: ['Su','Mo','Tu','We','Th','Fr','Sa'],
        months: ['January','February','March','April','May','June','July','August','September','October','November','December'],
        monthsShort: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        today: 'Today', clear: 'Clear', dateFormat: 'yyyy-MM-dd', timeFormat: '', firstDay: 1
    };
    document.querySelectorAll('.datepicker').forEach(function(el) {
        new AirDatepicker(el, {
            locale: locale,
            dateFormat: 'yyyy-MM-dd',
            autoClose: true,
            buttons: ['today']
        });
    });
})();
</script>
<script src="<?= e($js) ?>"></script>
</body>
</html>
    <?php
}
