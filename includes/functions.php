<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';

function h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

function formatINR(float $n): string {
    // Indian grouping: ##,##,###.##
    $neg = $n < 0; $n = abs($n);
    $parts = explode('.', number_format($n, 2, '.', ''));
    $intp = $parts[0]; $dec = $parts[1];
    if (strlen($intp) > 3) {
        $last3 = substr($intp, -3);
        $rest  = substr($intp, 0, -3);
        $rest  = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $intp  = $rest . ',' . $last3;
    }
    return ($neg?'-':'') . '₹' . $intp . '.' . $dec;
}

function formatDate(?string $d): string {
    if (!$d) return '';
    $t = strtotime($d); if (!$t) return h($d);
    return date('d-m-Y', $t);
}
function formatDateTime(?string $d): string {
    if (!$d) return '';
    $t = strtotime($d); if (!$t) return h($d);
    return date('d-m-Y H:i', $t);
}

function calcGST(float $taxable): array {
    return [
        'cgst'  => round($taxable * CGST_RATE, 2),
        'sgst'  => round($taxable * SGST_RATE, 2),
        'total' => round($taxable * GST_RATE, 2),
    ];
}

function timeAgo(string $datetime): string {
    $t = strtotime($datetime); if (!$t) return '';
    $d = time() - $t;
    if ($d < 60) return $d.'s ago';
    if ($d < 3600) return floor($d/60).'m ago';
    if ($d < 86400) return floor($d/3600).'h ago';
    return floor($d/86400).'d ago';
}

function getOnlineUsers(): array {
    $stmt = db()->prepare("
        SELECT u.id, u.name, u.avatar_initials AS initials, u.role,
               MAX(s.last_seen) AS last_seen,
               SUBSTRING_INDEX(GROUP_CONCAT(s.current_page ORDER BY s.last_seen DESC), ',', 1) AS current_page,
               TIMESTAMPDIFF(SECOND, MAX(s.last_seen), NOW()) AS seconds_ago
          FROM users u
          JOIN user_sessions s ON s.user_id = u.id
         WHERE s.last_seen >= NOW() - INTERVAL :recent SECOND
         GROUP BY u.id
         ORDER BY seconds_ago ASC");
    $stmt->bindValue(':recent', PRESENCE_RECENT, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function flash(string $msg, string $type='success'): void {
    if (session_status()===PHP_SESSION_NONE) session_start();
    $_SESSION['_flash'][] = ['msg'=>$msg,'type'=>$type];
}
function popFlash(): array {
    if (session_status()===PHP_SESSION_NONE) session_start();
    $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f;
}

function validGSTIN(string $g): bool {
    return (bool)preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $g);
}
