<?php
// /config/auth.php — session + role guards
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/constants.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id'       => (int)$_SESSION['user_id'],
        'name'     => $_SESSION['user_name']  ?? '',
        'email'    => $_SESSION['user_email'] ?? '',
        'role'     => $_SESSION['user_role']  ?? 'staff',
        'initials' => $_SESSION['user_initials'] ?? '',
    ];
}

function require_login(): void {
    if (!current_user()) {
        header('Location: login.php'); exit;
    }
    touch_presence();
}

function admin_only(): void {
    require_login();
    if (current_user()['role'] !== 'admin') {
        http_response_code(403);
        die('Forbidden — admin only.');
    }
}

function manager_and_above(): void {
    require_login();
    if (!in_array(current_user()['role'], ['admin','manager'], true)) {
        http_response_code(403);
        die('Forbidden — manager or admin only.');
    }
}

function all_staff(): void { require_login(); }

function touch_presence(): void {
    if (empty($_SESSION['user_id']) || empty($_SESSION['session_token'])) return;
    try {
        $stmt = db()->prepare("UPDATE user_sessions
            SET last_seen=NOW(), is_online=1, current_page=:p
            WHERE session_token=:t");
        $stmt->execute([
            ':p' => basename($_SERVER['SCRIPT_NAME'] ?? ''),
            ':t' => $_SESSION['session_token'],
        ]);
    } catch (Throwable $e) { /* swallow */ }
}
