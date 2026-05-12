<?php
// products.php — CRUD (FIXED MYSQLi VERSION)

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$conn = db();

/* ================= SAVE / UPDATE / DELETE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $id = (int)($_POST['id'] ?? 0);
        $action = $_POST['_action'] ?? 'save';

        $sku = trim($_POST['sku'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $unit = trim($_POST['unit'] ?? 'pcs');
        $moq = (int)($_POST['moq'] ?? 0);
        $hsn = trim($_POST['hsn_code'] ?? '');

        /* ================= DELETE ================= */
        if ($action === 'delete' && $id) {

            $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            flash("Product deleted.");
        }

        /* ================= UPDATE ================= */
        elseif ($id) {

            $stmt = $conn->prepare("
                UPDATE products 
                SET sku=?, name=?, category=?, unit=?, moq=?, hsn_code=? 
                WHERE id=?
            ");

            $stmt->bind_param(
                "ssssisi",
                $sku,
                $name,
                $category,
                $unit,
                $moq,
                $hsn,
                $id
            );

            $stmt->execute();
            $stmt->close();

            flash("Product updated.");
        }

        /* ================= INSERT ================= */
        else {

            $stmt = $conn->prepare("
                INSERT INTO products(sku,name,category,unit,moq,hsn_code)
                VALUES (?,?,?,?,?,?)
            ");

            $stmt->bind_param(
                "ssssss",
                $sku,
                $name,
                $category,
                $unit,
                $moq,
                $hsn
            );

            $stmt->execute();
            $stmt->close();

            flash("Product added.");
        }

    } catch (Throwable $e) {
        flash("Error: " . $e->getMessage(), "danger");
    }

    header("Location: products.php");
    exit;
}

/* ================= FETCH PRODUCTS ================= */

$rows = [];

$sql = "
    SELECT p.*, COALESCE(SUM(i.quantity),0) AS stock
    FROM products p
    LEFT JOIN inventory i ON i.product_id = p.id
    GROUP BY p.id
    ORDER BY p.id DESC
";

$res = $conn->query($sql);

while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}

/* ================= EDIT DATA ================= */

$editing = null;

if (!empty($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editing = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

$pageTitle = 'Products';
$breadcrumbs = [['label' => 'Products']];

include 'includes/header.php';
?>

<!-- ================= UI ================= -->

<div class="row g-3">

    <!-- FORM -->
    <div class="col-lg-4">

        <div class="card">

            <div class="card-header">
                <?= $editing ? 'Edit Product' : 'Add Product' ?>
            </div>

            <div class="card-body">

                <form method="post" class="row g-2">

                    <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
                    <input type="hidden" name="_action" value="save">

                    <div class="col-6">
                        <label class="form-label">SKU</label>
                        <input name="sku" class="form-control" required
                               value="<?= h($editing['sku'] ?? '') ?>">
                    </div>

                    <div class="col-6">
                        <label class="form-label">HSN Code</label>
                        <input name="hsn_code" class="form-control"
                               value="<?= h($editing['hsn_code'] ?? '') ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Name</label>
                        <input name="name" class="form-control" required
                               value="<?= h($editing['name'] ?? '') ?>">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <?php foreach (['FMCG','Electronics Accessories','Stationery'] as $c): ?>
                                <option <?= ($editing['category'] ?? '') === $c ? 'selected' : '' ?>>
                                    <?= $c ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-3">
                        <label class="form-label">Unit</label>
                        <input name="unit" class="form-control"
                               value="<?= h($editing['unit'] ?? 'pcs') ?>">
                    </div>

                    <div class="col-3">
                        <label class="form-label">MOQ</label>
                        <input type="number" name="moq" class="form-control"
                               value="<?= (int)($editing['moq'] ?? 0) ?>">
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary">
                            <?= $editing ? 'Update' : 'Add' ?>
                        </button>

                        <?php if ($editing): ?>
                            <a href="products.php" class="btn btn-link">Cancel</a>
                        <?php endif; ?>
                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- TABLE -->
    <div class="col-lg-8">

        <div class="card">

            <div class="card-header">All Products</div>

            <div class="card-body">

                <table class="table table-sm">

                    <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>HSN</th>
                        <th>MOQ</th>
                        <th>Stock</th>
                        <th></th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <td><?= h($r['sku']) ?></td>
                            <td><?= h($r['name']) ?></td>
                            <td><?= h($r['category']) ?></td>
                            <td><?= h($r['hsn_code']) ?></td>
                            <td><?= (int)$r['moq'] ?></td>

                            <td>
                                <?= (int)$r['stock'] ?>
                                <?php if ($r['stock'] < $r['moq']): ?>
                                    <span class="badge bg-danger">LOW</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>

                                <form method="post" class="d-inline"
                                      onsubmit="return confirm('Delete?')">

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