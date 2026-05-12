<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$pageTitle = 'SmartBundle AI';
$breadcrumbs = [
    ['label' => 'AI Features'],
    ['label' => 'SmartBundle']
];

$conn = db();

$query = "
SELECT
    p1.name AS product_a,
    p2.name AS product_b,
    COUNT(*) AS frequency

FROM so_items a

JOIN so_items b
    ON a.so_id = b.so_id
    AND a.product_id != b.product_id

JOIN products p1
    ON p1.id = a.product_id

JOIN products p2
    ON p2.id = b.product_id

GROUP BY a.product_id, b.product_id

ORDER BY frequency DESC

LIMIT 20
";

$result = $conn->query($query);

$bundles = [];

while($row = $result->fetch_assoc()) {
    $bundles[] = $row;
}

include 'includes/header.php';
?>

<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="kpi">
            <div class="label">AI Recommendations</div>
            <div class="value"><?= count($bundles) ?></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="kpi">
            <div class="label">Top Bundle</div>
            <div class="value" style="font-size:18px">
                <?= h($bundles[0]['product_a'] ?? '-') ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="kpi">
            <div class="label">Recommendation Engine</div>
            <div class="value" style="font-size:18px">
                Active
            </div>
        </div>
    </div>

</div>

<div class="card">

    <div class="card-header">
        Frequently Bought Together
    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>

                    <tr>
                        <th>#</th>
                        <th>Product A</th>
                        <th>Recommended Product</th>
                        <th>Frequency</th>
                        <th>Recommendation Strength</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach($bundles as $i => $b): ?>

                    <?php
                    $strength = 'Low';

                    if($b['frequency'] >= 4) {
                        $strength = 'High';
                    }
                    elseif($b['frequency'] >= 2) {
                        $strength = 'Medium';
                    }

                    $badge = 'bg-danger';

                    if($strength == 'High') {
                        $badge = 'bg-success';
                    }
                    elseif($strength == 'Medium') {
                        $badge = 'bg-warning text-dark';
                    }
                    ?>

                    <tr>

                        <td><?= $i + 1 ?></td>

                        <td><?= h($b['product_a']) ?></td>

                        <td><?= h($b['product_b']) ?></td>

                        <td><?= $b['frequency'] ?></td>

                        <td>
                            <span class="badge <?= $badge ?>">
                                <?= $strength ?>
                            </span>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>