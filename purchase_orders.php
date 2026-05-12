<?php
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

        if ($action === 'delete' && $id) {
            $stmt = $conn->prepare("DELETE FROM purchase_orders WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            flash('PO deleted.');
            header('Location: purchase_orders.php');
            exit;
        }

        $supplier_id = (int)$_POST['supplier_id'];
        $status = $_POST['status'] ?? 'draft';
        $items = $_POST['items'] ?? [];

        $sub = 0;
        foreach ($items as $it) {
            $sub += (float)$it['quantity'] * (float)$it['unit_price'];
        }

        $gst = round($sub * GST_RATE, 2);
        $total = round($sub + $gst, 2);

        if ($id) {
            $stmt = $conn->prepare("SELECT status FROM purchase_orders WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $oldStatus = $stmt->get_result()->fetch_assoc()['status'] ?? '';
            $stmt->close();

            $stmt = $conn->prepare("UPDATE purchase_orders SET supplier_id=?,status=?,total_amount=?,gst_amount=? WHERE id=?");
            $stmt->bind_param("issdi", $supplier_id, $status, $total, $gst, $id);
            $stmt->execute();
            $stmt->close();

            $conn->query("DELETE FROM po_items WHERE po_id=$id");

            $po_id = $id;
        } else {
            $stmt = $conn->prepare("INSERT INTO purchase_orders(supplier_id,created_by,status,total_amount,gst_amount) VALUES(?,?,?,?,?)");
            $uid = current_user()['id'];
            $stmt->bind_param("iisdd", $supplier_id, $uid, $status, $total, $gst);
            $stmt->execute();
            $po_id = $stmt->insert_id;
            $stmt->close();

            $oldStatus = '';
        }

        $stmt = $conn->prepare("INSERT INTO po_items(po_id,product_id,quantity,unit_price,received_qty) VALUES(?,?,?,?,?)");

        foreach ($items as $it) {
            $pid = (int)$it['product_id'];
            $qty = (int)$it['quantity'];
            $price = (float)$it['unit_price'];
            $rcv = ($status === 'received') ? $qty : 0;

            $stmt->bind_param("iiidi", $po_id, $pid, $qty, $price, $rcv);
            $stmt->execute();
        }

        $stmt->close();

        $conn->commit();

        flash('PO saved.');
        header('Location: purchase_orders.php?edit=' . $po_id);
        exit;

    } catch (Throwable $e) {
        if ($conn->in_transaction) $conn->rollback();
        flash('Error: ' . $e->getMessage(), 'danger');
    }
}

/* ================= MODE ================= */
$mode = !empty($_GET['new']) ? 'new'
      : (!empty($_GET['edit']) ? 'edit'
      : (!empty($_GET['print']) ? 'print'
      : 'list'));

/* ================= LIST ================= */
if ($mode === 'list') {

    $sql = "SELECT po.*, s.name sname
            FROM purchase_orders po
            JOIN suppliers s ON s.id=po.supplier_id
            ORDER BY po.id DESC";

    $res = $conn->query($sql);

    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }

    $pageTitle = 'Purchase Orders';
    include 'includes/header.php';
?>

<div class="card">
<table class="table">
<thead>
<tr><th>#</th><th>Supplier</th><th>Status</th><th>Total</th></tr>
</thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td>PO-<?= $r['id'] ?></td>
<td><?= h($r['sname']) ?></td>
<td><?= h($r['status']) ?></td>
<td><?= formatINR($r['total_amount']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<?php include 'includes/footer.php'; exit; }

/* ================= EDIT ================= */
$editing = null;
$items = [];

if ($mode === 'edit') {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM purchase_orders WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("SELECT * FROM po_items WHERE po_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }

    $stmt->close();
}

/* ================= DROPDOWNS ================= */
$suppliers = [];
$res = $conn->query("SELECT id,name FROM suppliers ORDER BY name");
while ($r = $res->fetch_assoc()) $suppliers[] = $r;

$products = [];
$res = $conn->query("SELECT id,sku,name FROM products ORDER BY name");
while ($r = $res->fetch_assoc()) $products[] = $r;

$productOptions = "";
foreach ($products as $p) {
    $productOptions .= '<option value="'.$p['id'].'">'.$p['sku'].' - '.$p['name'].'</option>';
}

$pageTitle = $editing ? 'Edit PO' : 'New PO';
include 'includes/header.php';
?>

<form method="post">
<input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">

<div class="card mb-3">
<div class="card-body">

<select name="supplier_id" class="form-select mb-3">
<?php foreach ($suppliers as $s): ?>
<option value="<?= $s['id'] ?>" <?= ($editing['supplier_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>>
<?= h($s['name']) ?>
</option>
<?php endforeach; ?>
</select>

<select name="status" class="form-select mb-3">
<?php foreach (['draft','sent','received'] as $st): ?>
<option <?= ($editing['status'] ?? '') == $st ? 'selected' : '' ?>><?= $st ?></option>
<?php endforeach; ?>
</select>

</div>
</div>

<div class="card mb-3">
<div class="card-body">

<table class="table">
<tbody>
<?php foreach ($items as $it): ?>
<tr>
<td>
<select name="items[][product_id]" class="form-select">
<?= $productOptions ?>
</select>
</td>
<td><input name="items[][quantity]" value="<?= $it['quantity'] ?>"></td>
<td><input name="items[][unit_price]" value="<?= $it['unit_price'] ?>"></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>
</div>

<button class="btn btn-primary">Save PO</button>
</form>

<?php include 'includes/footer.php'; ?>