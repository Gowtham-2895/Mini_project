<?php
// audit_trail.php — FIXED Stable Version

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

/* ================= PAGE CONFIG (MUST BEFORE HEADER) ================= */
$pageTitle = 'AuditTrail';

/* ================= HEADER ================= */
include 'includes/header.php';

/* ================= DB ================= */
$conn = db();

/* ================= SAFE INIT ================= */
$logs = [];
$modules = [];

/* ================= FILTER ================= */
$module = $_GET['module'] ?? '';
$moduleSafe = $conn->real_escape_string($module);

/* ================= QUERY (SAFE GUARD) ================= */
$sql = "
    SELECT 
        a.id,
        a.action,
        a.module,
        a.description,
        a.created_at,
        u.name AS user_name
    FROM audit_logs a
    LEFT JOIN users u ON u.id = a.user_id
";

if (!empty($module)) {
    $sql .= " WHERE a.module = '$moduleSafe' ";
}

$sql .= " ORDER BY a.created_at DESC LIMIT 100";

$res = $conn->query($sql);

/* ================= CHECK QUERY ================= */
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $logs[] = $row;
    }
}

/* ================= MODULE LIST ================= */
$mres = $conn->query("
    SELECT DISTINCT module 
    FROM audit_logs
    WHERE module IS NOT NULL
");

if ($mres) {
    while ($r = $mres->fetch_assoc()) {
        $modules[] = $r['module'];
    }
}
?>

<!-- ================= UI ================= -->

<div class="row g-3 mb-3">

    <div class="col-md-4">

        <div class="card">

            <div class="card-body">

                <label class="form-label fw-semibold">Filter Module</label>

                <select class="form-select"
                        onchange="window.location='?module='+this.value">

                    <option value="">All Modules</option>

                    <?php foreach ($modules as $m): ?>

                        <option value="<?= h($m) ?>"
                            <?= $module === $m ? 'selected' : '' ?>>

                            <?= h($m) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

    </div>

</div>

<!-- ================= TABLE ================= -->

<div class="card">

    <div class="card-header">
        System Activity Log
    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered align-middle">

                <thead>
                    <tr>
                        <th>User</th>
                        <th>Module</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>Time</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($logs)): ?>

                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                No audit logs found
                            </td>
                        </tr>

                    <?php endif; ?>

                    <?php foreach ($logs as $log): ?>

                        <?php
                        $badge =
                            ($log['action'] ?? '') === 'CREATE' ? 'badge-high' :
                            (($log['action'] ?? '') === 'UPDATE' ? 'badge-med' : 'badge-low');
                        ?>

                        <tr>

                            <td><?= h($log['user_name'] ?? 'System') ?></td>

                            <td>
                                <span class="badge bg-secondary">
                                    <?= h($log['module'] ?? '-') ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge <?= $badge ?>">
                                    <?= h($log['action'] ?? '-') ?>
                                </span>
                            </td>

                            <td><?= h($log['description'] ?? '-') ?></td>

                            <td>
                                <?= !empty($log['created_at'])
                                    ? date('d M Y, h:i A', strtotime($log['created_at']))
                                    : '-' ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>