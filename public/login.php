<?php
require_once __DIR__ . '/../app/layout.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = post('username');
    $password = post('password');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } elseif (login_attempt($username, $password)) {
        audit('login.success', 'user', (string) current_user()['id'], 'Signed in');
        flash('success', 'Welcome back, ' . current_user()['name'] . '.');
        redirect('dashboard.php');
    } else {
        audit('login.failed', 'user', null, 'Invalid credentials', $username);
        $error = 'Invalid username or password.';
    }
}

layout_start('Login');
?>
<div class="login-wrap">
    <form class="card login-card" method="post" data-validate>
        <h2 class="card-title">Sign in to IRMS</h2>
        <p class="login-subtitle">Secure access for administrators and internship assessors.</p>
        <?php if ($error): ?>
            <div class="flash flash-error"><?= e($error) ?></div>
        <?php endif; ?>

        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required autofocus
                   value="<?= e($username) ?>" maxlength="50">
        </div>

        <div class="field" style="margin-top:12px">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required minlength="6" maxlength="100">
        </div>

        <div class="actions">
            <button type="submit" class="btn">Sign in</button>
        </div>

    </form>
</div>
<?php
layout_end();
