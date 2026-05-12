<?php
// sales_orders.php — list + create/edit + invoice print

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$conn = db();

/* ================= SAVE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {

        $conn->begin_transaction();

        $id = (int)($_POST['id'] ?? 0);
        $action = $_POST['_action'] ?? 'save';

        /* ================= DELETE ================= */
        if ($action === 'delete' && $id) {

            $stmt = $conn->prepare("DELETE FROM sales_orders WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $stmt = $conn->prepare("DELETE FROM so_items WHERE so_id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $conn->commit();
            flash("SO deleted.");
            header("Location: sales_orders.php");
            exit;
        }

        /* ================= INPUT ================= */
        $customer = trim($_POST['customer_name'] ?? '');
        $cgstin = strtoupper(trim($_POST['customer_gstin'] ?? ''));
        $status = $_POST['status'] ?? 'pending';
        $items = $_POST['items'] ?? [];

        if (!$customer || empty($items)) {
            throw new Exception("Customer or items missing");
        }

        /* ================= TOTAL CALC ================= */
        $sub = 0;

        foreach ($items as $it) {
            $qty = (float)($it['quantity'] ?? 0);
            $price = (float)($it['unit_price'] ?? 0);
            $disc = (float)($it['discount_pct'] ?? 0);

            $sub += $qty * $price * (1 - $disc / 100);
        }

        $gst = round($sub * GST_RATE, 2);
        $total = round($sub + $gst, 2);

        /* ================= UPDATE ================= */
        if ($id) {

            $stmt = $conn->prepare("
                UPDATE sales_orders 
                SET customer_name=?, customer_gstin=?, status=?, total_amount=?, gst_amount=?
                WHERE id=?
            ");

            $stmt->bind_param("sssddi", $customer, $cgstin, $status, $total, $gst, $id);
            $stmt->execute();

            $conn->query("DELETE FROM so_items WHERE so_id=$id");
            $so_id = $id;

        } else {

            $stmt = $conn->prepare("
                INSERT INTO sales_orders(customer_name,customer_gstin,created_by,status,total_amount,gst_amount)
                VALUES (?,?,?,?,?,?)
            ");

            $uid = current_user()['id'];

            $stmt->bind_param("sssidd", $customer, $cgstin, $uid, $status, $total, $gst);
            $stmt->execute();

            $so_id = $conn->insert_id;
        }

        /* ================= ITEMS ================= */
        $stmt = $conn->prepare("
            INSERT INTO so_items(so_id,product_id,quantity,unit_price,discount_pct)
            VALUES (?,?,?,?,?)
        ");

        foreach ($items as $it) {

            $stmt->bind_param(
                "iiidd",
                $so_id,
                $it['product_id'],
                $it['quantity'],
                $it['unit_price'],
                $it['discount_pct']
            );

            $stmt->execute();
        }

        $conn->commit();

        flash("SO saved.");
        header("Location: sales_orders.php?edit=$so_id");
        exit;

    } catch (Throwable $e) {
        $conn->rollback();
        flash("Error: " . $e->getMessage(), "danger");
    }
}

/* ================= MODE ================= */
$mode = $_GET['new'] ?? ($_GET['edit'] ?? ($_GET['print'] ?? 'list'));

/* ================= LIST ================= */
if (!isset($_GET['new']) && !isset($_GET['edit']) && !isset($_GET['print'])) {

    $rows = [];
    $res = $conn->query("
        SELECT so.*, u.name AS uname 
        FROM sales_orders so 
        LEFT JOIN users u ON u.id = so.created_by
        ORDER BY so.id DESC
    ");

    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }

    $pageTitle = 'Sales Orders';
    include 'includes/header.php';
?>
<div class="card">
<div class="card-body">

<a class="btn btn-success mb-3" href="?new=1">New SO</a>

<table class="table">
<thead>
<tr>
<th>#</th><th>Customer</th><th>Status</th><th>Total</th><th></th>
</tr>
</thead>

<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td>SO-<?= $r['id'] ?></td>
<td><?= h($r['customer_name']) ?></td>
<td><?= h($r['status']) ?></td>
<td><?= $r['total_amount'] ?></td>
<td>
<a href="?edit=<?= $r['id'] ?>">Edit</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>
</div>

<?php include 'includes/footer.php'; exit; }