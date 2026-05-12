<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$pageTitle = "DemandPulse";

/* ================= HEADER (includes sidebar + layout start) ================= */
include 'includes/header.php';

/* ================= CONSTANTS ================= */
const ALPHA = 0.3;
const BETA = 0.1;
const HORIZON = 3;
const CONFIDENCE = 0.15;

/* ================= SAFE DB ================= */
$conn = db();

if (!$conn) {
    die("Database connection failed");
}

/* ================= FORECAST FUNCTION ================= */
function holt_forecast(array $series, int $horizon = 3): array
{
    $n = count($series);

    if ($n < 2) {
        return array_fill(0, $horizon, $series[0] ?? 0);
    }

    $level = $series[0];
    $trend = $series[1] - $series[0];

    for ($i = 1; $i < $n; $i++) {

        $prev = $level;

        $level = ALPHA * $series[$i]
               + (1 - ALPHA) * ($level + $trend);

        $trend = BETA * ($level - $prev)
               + (1 - BETA) * $trend;
    }

    $out = [];

    for ($k = 1; $k <= $horizon; $k++) {
        $out[] = max(0, round($level + ($k * $trend)));
    }

    return $out;
}

/* ================= PRODUCTS ================= */
$products = [];

$res = $conn->query("
    SELECT p.id, p.name, p.sku,
           COALESCE((SELECT SUM(quantity) FROM inventory WHERE product_id=p.id),0) AS stock
    FROM products p
    ORDER BY p.name
");

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $products[] = $row;
    }
}

if (empty($products)) {
    die("No products found");
}

$selectedProduct = (int)($_GET['product'] ?? $products[0]['id']);

$forecastTable = [];

$chartLabels = [];
$chartActual = [];
$chartForecast = [];
$chartUpper = [];
$chartLower = [];

/* ================= PROCESS ================= */
foreach ($products as $product) {

    $stmt = $conn->prepare("
        SELECT period_month, quantity_sold
        FROM demand_history
        WHERE product_id = ?
        ORDER BY period_month
    ");

    if (!$stmt) continue;

    $stmt->bind_param("i", $product['id']);
    $stmt->execute();

    $res2 = $stmt->get_result();

    $history = [];
    while ($r = $res2->fetch_assoc()) {
        $history[] = $r;
    }

    $stmt->close();

    $series = array_map(fn($r) => (int)$r['quantity_sold'], $history);

    $forecast = holt_forecast($series, HORIZON);

    $avg = array_sum($forecast) / HORIZON;

    $days = $avg > 0
        ? round($product['stock'] / ($avg / 30), 1)
        : 999;

    $urgency = ($days < 15) ? 'HIGH' : (($days < 35) ? 'MEDIUM' : 'LOW');

    $forecastTable[] = [
        'product' => $product,
        'forecast' => $forecast,
        'days' => $days,
        'urgency' => $urgency
    ];

    /* ================= CHART DATA ================= */
    if ($product['id'] == $selectedProduct) {

        foreach ($history as $r) {
            $chartLabels[] = date('M-y', strtotime($r['period_month']));
            $chartActual[] = (int)$r['quantity_sold'];
        }

        for ($i = 1; $i <= HORIZON; $i++) {
            $chartLabels[] = date('M-y', strtotime("+$i month"));
        }

        $n = count($chartActual);

        $chartForecast = array_merge(
            array_fill(0, max(0, $n - 1), null),
            [end($chartActual)],
            $forecast
        );

        $chartActual = array_merge(
            $chartActual,
            array_fill(0, HORIZON, null)
        );

        foreach ($chartForecast as $v) {
            if ($v === null) {
                $chartUpper[] = null;
                $chartLower[] = null;
            } else {
                $chartUpper[] = round($v * (1 + CONFIDENCE));
                $chartLower[] = round($v * (1 - CONFIDENCE));
            }
        }
    }
}
?>

<!-- ================= PAGE CONTENT ================= -->

<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="card">
            <div class="card-body">

                <label class="form-label fw-semibold">Select Product</label>

                <select class="form-select"
                        onchange="window.location='?product='+this.value">

                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['id'] ?>"
                            <?= $p['id'] == $selectedProduct ? 'selected' : '' ?>>
                            <?= h($p['sku']) ?> — <?= h($p['name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

            </div>
        </div>
    </div>

</div>

<!-- CHART -->
<div class="card mb-4">
    <div class="card-header">AI Demand Forecast</div>
    <div class="card-body">
        <canvas id="forecastChart" height="100"></canvas>
    </div>
</div>

<!-- TABLE -->
<div class="card">
    <div class="card-header">Smart Restock Recommendations</div>
    <div class="card-body">

        <table class="table table-bordered">

            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Product</th>
                    <th>Stock</th>
                    <th>Forecast</th>
                    <th>Days</th>
                    <th>Urgency</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($forecastTable as $item): ?>
                <?php $p = $item['product']; ?>

                <tr>
                    <td><?= h($p['sku']) ?></td>
                    <td><?= h($p['name']) ?></td>
                    <td><?= (int)$p['stock'] ?></td>
                    <td><?= implode(' / ', array_map('round', $item['forecast'])) ?></td>
                    <td><?= $item['days'] ?></td>
                    <td><?= $item['urgency'] ?></td>
                </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>
</div>

<!-- CHART JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
new Chart(document.getElementById('forecastChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [
            { label:'Actual', data:<?= json_encode($chartActual) ?>, borderColor:'#4361ee', tension:0.3 },
            { label:'Forecast', data:<?= json_encode($chartForecast) ?>, borderColor:'#f59e0b', borderDash:[6,4], tension:0.3 },
            { label:'Upper', data:<?= json_encode($chartUpper) ?>, borderColor:'rgba(245,158,11,.3)', pointRadius:0 },
            { label:'Lower', data:<?= json_encode($chartLower) ?>, borderColor:'rgba(245,158,11,.3)', pointRadius:0 }
        ]
    }
});
</script>

<?php include 'includes/footer.php'; ?>