<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

csrf_check();

$uid = current_user()['id'] ?? null;
audit('logout', 'user', $uid !== null ? (string) $uid : null, 'Signed out');
logout();
session_start();
flash('info', 'You have been signed out.');
redirect('login.php');
