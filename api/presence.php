<?php
// /api/presence.php — heartbeat + activity feed
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if (!current_user()) { echo json_encode(['error'=>'unauth']); exit; }

// Update heartbeat
$page = $_GET['page'] ?? basename($_SERVER['SCRIPT_NAME']);
try {
    db()->prepare("UPDATE user_sessions SET last_seen=NOW(), is_online=1, current_page=:p WHERE session_token=:t")
        ->execute([':p'=>substr($page,0,255), ':t'=>$_SESSION['session_token'] ?? '']);
} catch (Throwable $e) {}

if (!empty($_GET['activity'])) {
    $stmt = db()->query("
        SELECT a.*, u.avatar_initials AS initials
          FROM audit_log a LEFT JOIN users u ON u.id=a.changed_by
         ORDER BY a.changed_at DESC LIMIT 10");
    $rows = $stmt->fetchAll();
    $out = array_map(fn($r)=>[
        'user'=>$r['changed_by_name'] ?: 'System',
        'initials'=>$r['initials'] ?: '?',
        'action'=>$r['action'],
        'table_name'=>$r['table_name'],
        'record_id'=>$r['record_id'],
        'ago'=>timeAgo($r['changed_at']),
    ], $rows);
    echo json_encode(['activity'=>$out]); exit;
}

echo json_encode(['online_users'=>getOnlineUsers()]);
