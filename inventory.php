<?php
// inventory.php — CRUD with low-stock view (FIXED MYSQLI VERSION)

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$conn = db();

/* ================= SAVE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {

        $id = (int)($_POST['id'] ?? 0);

        $product_id = (int)($_POST['product_id'] ?? 0);
        $supplier_id = (int)($_POST['supplier_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);
        $purchase_price = (float)($_POST['purchase_price'] ?? 0);
        $selling_price = (float)($_POST['selling_price'] ?? 0);
        $batch_no = trim($_POST['batch_no'] ?? '');
        $expiry_date = $_POST['expiry_date'] ?: null;

        $action = $_POST['_action'] ?? 'save';

        /* DELETE */
        if ($action === 'delete' && $id) {

            $stmt = $conn->prepare("DELETE FROM inventory WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            flash('Deleted.');

        }

        /* UPDATE */
        elseif ($id) {

            $stmt = $conn->prepare("
                UPDATE inventory
                SET product_id=?, supplier_id=?, quantity=?, purchase_price=?,
                    selling_price=?, batch_no=?, expiry_date=?
                WHERE id=?
            ");

            $stmt->bind_param(
                "iiiddssi",
                $product_id,
                $supplier_id,
                $quantity,
                $purchase_price,
                $selling_price,
                $batch_no,
                $expiry_date,
                $id
            );

            $stmt->execute();
            $stmt->close();

            flash('Updated.');
        }

        /* INSERT */
        else {

            $stmt = $conn->prepare("
                INSERT INTO inventory
                (product_id, supplier_id, quantity, purchase_price, selling_price, batch_no, expiry_date)
                VALUES (?,?,?,?,?,?,?)
            ");

            $stmt->bind_param(
                "iiiddss",
                $product_id,
                $supplier_id,
                $quantity,
                $purchase_price,
                $selling_price,
                $batch_no,
                $expiry_date
            );

            $stmt->execute();
            $stmt->close();

            flash('Batch added.');
        }

    } catch (Throwable $e) {
        flash('Error: ' . $e->getMessage(), 'danger');
    }

    header("Location: inventory.php");
    exit;
}

/* ================= LOW STOCK FILTER ================= */
$lowstock = !empty($_GET['lowstock']);

/* ================= MAIN QUERY ================= */

$sql = "
    SELECT 
        i.*,
        p.sku,
        p.name AS pname,
        p.moq,
        s.name AS sname
    FROM inventory i
    JOIN products p ON p.id = i.product_id
    LEFT JOIN suppliers s ON s.id = i.supplier_id
";

if ($lowstock) {
    $sql .= "
        WHERE p.id IN (
            SELECT product_id
            FROM inventory
            GROUP BY product_id
            HAVING SUM(quantity) < MAX(moq)
        )
    ";
}

$sql .= " ORDER BY i.id DESC";

$result = $conn->query($sql);

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

/* ================= DROPDOWNS ================= */

$products = [];
$res = $conn->query("SELECT id, sku, name FROM products ORDER BY name");
while ($r = $res->fetch_assoc()) {
    $products[] = $r;
}

$suppliers = [];
$res2 = $conn->query("SELECT id, name FROM suppliers ORDER BY name");
while ($r = $res2->fetch_assoc()) {
    $suppliers[] = $r;
}

/* ================= EDIT ================= */

$editing = null;

if (!empty($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM inventory WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$pageTitle = 'Inventory';
$breadcrumbs = [['label' => 'Inventory']];

include 'includes/header.php';
?>

<div class="row g-3">

    <!-- FORM -->
    <div class="col-lg-4">

        <div class="card">
            <div class="card-header">
                <?= $editing ? 'Edit Batch' : 'Add Batch' ?>
            </div>

            <div class="card-body">

                <form method="post" class="row g-2">

                    <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
                    <input type="hidden" name="_action" value="save">

                    <div class="col-12">
                        <label>Product</label>
                        <select name="product_id" class="form-select" required>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= $p['id'] ?>"
                                    <?= ($editing['product_id'] ?? 0) == $p['id'] ? 'selected' : '' ?>>
                                    <?= h($p['sku'] . ' — ' . $p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label>Supplier</label>
                        <select name="supplier_id" class="form-select">
                            <option value="0">—</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= $s['id'] ?>"
                                    <?= ($editing['supplier_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>>
                                    <?= h($s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-4">
                        <label>Qty</label>
                        <input type="number" name="quantity" class="form-control"
                               value="<?= (int)($editing['quantity'] ?? 0) ?>">
                    </div>

                    <div class="col-4">
                        <label>Buy ₹</label>
                        <input type="number" step="0.01" name="purchase_price" class="form-control"
                               value="<?= (float)($editing['purchase_price'] ?? 0) ?>">
                    </div>

                    <div class="col-4">
                        <label>Sell ₹</label>
                        <input type="number" step="0.01" name="selling_price" class="form-control"
                               value="<?= (float)($editing['selling_price'] ?? 0) ?>">
                    </div>

                    <div class="col-7">
                        <label>Batch</label>
                        <input name="batch_no" class="form-control"
                               value="<?= h($editing['batch_no'] ?? '') ?>">
                    </div>

                    <div class="col-5">
                        <label>Expiry</label>
                        <input type="date" name="expiry_date" class="form-control"
                               value="<?= h($editing['expiry_date'] ?? '') ?>">
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary">
                            <?= $editing ? 'Update' : 'Add' ?>
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>

    <!-- TABLE -->
    <div class="col-lg-8">

        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <span><?= $lowstock ? 'Low Stock' : 'Inventory' ?></span>

                <a href="inventory.php<?= $lowstock ? '' : '?lowstock=1' ?>"
                   class="btn btn-sm btn-outline-warning">
                    <?= $lowstock ? 'Show All' : 'Low Stock Only' ?>
                </a>
            </div>

            <div class="card-body">

                <table class="table table-sm">
                    <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Product</th>
                        <th>Supplier</th>
                        <th>Qty</th>
                        <th>Buy</th>
                        <th>Sell</th>
                        <th>Batch</th>
                        <th>Expiry</th>
                        <th></th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= h($r['sku']) ?></td>
                            <td><?= h($r['pname']) ?></td>
                            <td><?= h($r['sname'] ?? '—') ?></td>

                            <td>
                                <?= (int)$r['quantity'] ?>
                                <?php if ($r['quantity'] < $r['moq']): ?>
                                    <span class="badge bg-danger">LOW</span>
                                <?php endif; ?>
                            </td>

                            <td><?= number_format($r['purchase_price'], 2) ?></td>
                            <td><?= number_format($r['selling_price'], 2) ?></td>
                            <td><?= h($r['batch_no']) ?></td>
                            <td><?= h($r['expiry_date']) ?></td>

                            <td>
                                <a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="_action" value="delete">
                                    <button class="btn btn-sm btn-danger">X</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>

                </table>

            </div>
        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>