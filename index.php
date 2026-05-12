<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$u = current_user();

$conn = db();

/* KPI QUERIES */
$q1 = $conn->query("
    SELECT COUNT(*) AS c
    FROM purchase_orders
    WHERE status IN('sent','confirmed')
");
$r1 = $q1->fetch_assoc();

$q2 = $conn->query("
    SELECT COUNT(*) AS c
    FROM sales_orders
    WHERE status IN('pending','confirmed','shipped')
");
$r2 = $q2->fetch_assoc();

$q3 = $conn->query("
    SELECT COALESCE(SUM(total_amount),0) AS s
    FROM sales_orders
    WHERE DATE(created_at)=CURDATE()
");
$r3 = $q3->fetch_assoc();

$q4 = $conn->query("
    SELECT COUNT(*) AS c
    FROM purchase_orders
    WHERE status IN('draft','sent')
");
$r4 = $q4->fetch_assoc();

$kpis = [
    'active_orders' => (int)$r1['c'] + (int)$r2['c'],
    'today_revenue' => (float)$r3['s'],
    'pending_pos'   => (int)$r4['c'],
    'low_stock'     => 0
];

/* REVENUE DATA */
$revLabels = [];
$revValues = [];

$revQuery = $conn->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') AS m,
           SUM(total_amount) AS t
    FROM sales_orders
    GROUP BY m
    ORDER BY m
");

while($row = $revQuery->fetch_assoc()) {
    $revLabels[] = $row['m'];
    $revValues[] = (float)$row['t'];
}

/* CATEGORY DATA */
$catLabels = [];
$catValues = [];

$catQuery = $conn->query("
    SELECT p.category AS c,
           SUM(si.quantity * si.unit_price) AS v
    FROM so_items si
    JOIN products p ON p.id = si.product_id
    GROUP BY p.category
");

while($row = $catQuery->fetch_assoc()) {
    $catLabels[] = $row['c'];
    $catValues[] = (float)$row['v'];
}

$pageTitle = 'Dashboard';

include 'includes/header.php';
?>

<div class="row g-3 mb-4">

    <div class="col-md-3">
        <div class="kpi">
            <div class="label">Active Orders</div>
            <div class="value"><?= $kpis['active_orders'] ?></div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="kpi">
            <div class="label">Today's Revenue</div>
            <div class="value">₹<?= number_format($kpis['today_revenue']) ?></div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="kpi">
            <div class="label">Pending POs</div>
            <div class="value"><?= $kpis['pending_pos'] ?></div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="kpi">
            <div class="label">Low Stock</div>
            <div class="value"><?= $kpis['low_stock'] ?></div>
        </div>
    </div>

</div>

<div class="row g-4">

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                Monthly Revenue
            </div>
            <div class="card-body">
                <canvas id="revChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                Category Sales
            </div>
            <div class="card-body">
                <canvas id="catChart"></canvas>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

const revCtx = document.getElementById('revChart');

new Chart(revCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($revLabels) ?>,
        datasets: [{
            label: 'Revenue',
            data: <?= json_encode($revValues) ?>
        }]
    }
});

const catCtx = document.getElementById('catChart');

new Chart(catCtx, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($catLabels) ?>,
        datasets: [{
            data: <?= json_encode($catValues) ?>
        }]
    }
});

</script>

<?php include 'includes/footer.php'; ?>