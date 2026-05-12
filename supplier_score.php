<?php
// supplier_score.php — SupplierScore AI Module (FIXED)

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

/* ================= PAGE ================= */
$pageTitle = 'SupplierScore';

/* ================= HEADER ================= */
include 'includes/header.php';

/* ================= DB ================= */
$conn = db();

/* ================= SUPPLIERS ================= */
$suppliers = [];
$res = $conn->query("
    SELECT id, name
    FROM suppliers
    ORDER BY name
");

while ($row = $res->fetch_assoc()) {
    $suppliers[] = $row;
}

/* ================= HELPERS ================= */
function clamp($v) {
    return max(0, min(1, $v));
}

/* ================= SCORES ================= */
$scoreTable = [];

foreach ($suppliers as $s) {

    $id = $s['id'];

    /* ================= OTIF ================= */
    $otifRes = $conn->query("
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) AS ok
        FROM purchase_orders
        WHERE supplier_id = $id
    ");

    $otifRow = $otifRes->fetch_assoc();

    $otif = $otifRow['total'] > 0
        ? $otifRow['ok'] / $otifRow['total']
        : 0;

    /* ================= LEAD TIME CONSISTENCY ================= */
    $leadRes = $conn->query("
        SELECT DATEDIFF(updated_at, created_at) AS lead_time
        FROM purchase_orders
        WHERE supplier_id = $id
          AND status = 'received'
    ");

    $times = [];

    while ($r = $leadRes->fetch_assoc()) {
        $times[] = (int)$r['lead_time'];
    }

    $avg = $times ? array_sum($times) / count($times) : 0;

    $std = 0;

    if (count($times) > 1) {
        $var = 0;
        foreach ($times as $t) {
            $var += pow($t - $avg, 2);
        }
        $std = sqrt($var / count($times));
    }

    $consistency = $avg > 0 ? 1 - ($std / $avg) : 0;
    $consistency = clamp($consistency);

    /* ================= PRICE STABILITY ================= */
    $priceRes = $conn->query("
        SELECT total_amount
        FROM purchase_orders
        WHERE supplier_id = $id
    ");

    $prices = [];

    while ($r = $priceRes->fetch_assoc()) {
        $prices[] = (float)$r['total_amount'];
    }

    $avgPrice = $prices ? array_sum($prices) / count($prices) : 0;

    $var = 0;

    foreach ($prices as $p) {
        $var += pow($p - $avgPrice, 2);
    }

    $stdPrice = $prices ? sqrt($var / count($prices)) : 0;

    $cv = $avgPrice > 0 ? $stdPrice / $avgPrice : 1;

    $priceStability = clamp(1 - $cv);

    /* ================= DEFECT RATE ================= */
    $defRes = $conn->query("
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS bad
        FROM purchase_orders
        WHERE supplier_id = $id
    ");

    $def = $defRes->fetch_assoc();

    $defect = $def['total'] > 0
        ? 1 - ($def['bad'] / $def['total'])
        : 1;

    $defect = clamp($defect);

    /* ================= FINAL SCORE ================= */
    $score =
        ($otif * 0.40) +
        ($consistency * 0.25) +
        ($priceStability * 0.20) +
        ($defect * 0.15);

    $scoreTable[] = [
        'name' => $s['name'],
        'otif' => $otif,
        'consistency' => $consistency,
        'price' => $priceStability,
        'defect' => $defect,
        'score' => round($score * 100, 2)
    ];
}
?>

<!-- ================= UI ================= -->

<div class="card mb-4">
    <div class="card-header">
        SupplierScore AI Ranking
    </div>

    <div class="card-body">

        <table class="table table-bordered align-middle">

            <thead>
                <tr>
                    <th>Supplier</th>
                    <th>OTIF</th>
                    <th>Consistency</th>
                    <th>Price Stability</th>
                    <th>Defect</th>
                    <th>Score</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($scoreTable as $s): ?>

                    <?php
                    $badge =
                        $s['score'] > 80 ? 'badge-high' :
                        ($s['score'] > 60 ? 'badge-med' : 'badge-low');
                    ?>

                    <tr>
                        <td><?= h($s['name']) ?></td>
                        <td><?= round($s['otif'] * 100, 1) ?>%</td>
                        <td><?= round($s['consistency'] * 100, 1) ?>%</td>
                        <td><?= round($s['price'] * 100, 1) ?>%</td>
                        <td><?= round($s['defect'] * 100, 1) ?>%</td>
                        <td>
                            <span class="badge <?= $badge ?>">
                                <?= $s['score'] ?>
                            </span>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>
</div>

<?php include 'includes/footer.php'; ?>