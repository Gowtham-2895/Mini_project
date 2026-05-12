<?php
require_once __DIR__ . '/config/auth.php';

/* ALWAYS ensure session is active */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* mark user offline in DB */
if (!empty($_SESSION['session_token'])) {
    try {
        db()->prepare("UPDATE user_sessions SET is_online=0 WHERE session_token=?")
            ->execute([$_SESSION['session_token']]);
    } catch (Throwable $e) {}
}

/* clear session array */
$_SESSION = [];

/* destroy session */
session_destroy();

/* remove session cookie (IMPORTANT FIX) */
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

/* redirect */
header('Location: login.php');
exit;