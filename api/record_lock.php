<?php
require_once __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
if (!current_user()) { echo json_encode(['error'=>'unauth']); exit; }

$action = $_GET['action'] ?? '';
$table  = $_GET['table']  ?? '';
$id     = (int)($_GET['id'] ?? 0);
$uid    = current_user()['id'];

if (!in_array($table, ['purchase_orders','sales_orders'], true) || !$id) {
    echo json_encode(['error'=>'bad_params']); exit;
}

try {
    db()->exec("DELETE FROM record_locks WHERE expires_at < NOW()");

    if ($action === 'lock') {
        $stmt = db()->prepare("SELECT rl.*, u.name AS holder_name FROM record_locks rl
            JOIN users u ON u.id=rl.locked_by
            WHERE table_name=? AND record_id=?");
        $stmt->execute([$table,$id]);
        $existing = $stmt->fetch();

        if ($existing && (int)$existing['locked_by'] !== $uid) {
            echo json_encode(['locked_by_other'=>true,'holder_name'=>$existing['holder_name']]); exit;
        }
        $exp = date('Y-m-d H:i:s', time() + 300);
        if ($existing) {
            db()->prepare("UPDATE record_locks SET locked_at=NOW(), expires_at=? WHERE id=?")
                ->execute([$exp,$existing['id']]);
        } else {
            db()->prepare("INSERT INTO record_locks(table_name,record_id,locked_by,expires_at) VALUES(?,?,?,?)")
                ->execute([$table,$id,$uid,$exp]);
        }
        echo json_encode(['ok'=>true,'locked_by_other'=>false]); exit;
    }

    if ($action === 'release') {
        db()->prepare("DELETE FROM record_locks WHERE table_name=? AND record_id=? AND locked_by=?")
            ->execute([$table,$id,$uid]);
        echo json_encode(['ok'=>true]); exit;
    }
    echo json_encode(['error'=>'bad_action']);
} catch (Throwable $e) {
    echo json_encode(['error'=>$e->getMessage()]);
}
