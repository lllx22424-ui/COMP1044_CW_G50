<?php
/**
 * Audit log: append-only, records sensitive operations
 * Usage:  audit('student.create', 'student', $sid, "Added {$name}");
 * Silently fails (log write failure must not block business flow)
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

function audit(string $action, ?string $targetType = null, ?string $targetId = null, ?string $details = null, ?string $usernameOverride = null): void
{
    try {
        $user = current_user();
        $userId   = $user['id'] ?? null;
        // Login failure scenario has no session yet; allow explicit username override
        $username = $usernameOverride !== null ? $usernameOverride : ($user['username'] ?? 'anonymous');
        $ip       = $_SERVER['REMOTE_ADDR'] ?? null;
        if ($ip === '::1') $ip = '127.0.0.1';

        $stmt = db()->prepare(
            'INSERT INTO audit_log (user_id, username, action, target_type, target_id, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $username, $action, $targetType, $targetId, $details, $ip]);
    } catch (Throwable $e) {
        // Silent on log failure to avoid disrupting main flow
        error_log('audit log failed: ' . $e->getMessage());
    }
}
