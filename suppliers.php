<?php
// suppliers.php (FIXED + CLEAN)

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$conn = db();

/* ================= SAVE / UPDATE / DELETE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $id = (int)($_POST['id'] ?? 0);
        $action = $_POST['_action'] ?? 'save';

        $name = trim($_POST['name'] ?? '');
        $gstin = strtoupper(trim($_POST['gstin'] ?? ''));
        $contact = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');

        if ($gstin && !validGSTIN($gstin)) {
            throw new Exception("Invalid GSTIN format");
        }

        /* ================= DELETE ================= */
        if ($action === 'delete' && $id) {

            $stmt = $conn->prepare("DELETE FROM suppliers WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            flash("Deleted.");

        }

        /* ================= UPDATE ================= */
        elseif ($id) {

            $stmt = $conn->prepare("
                UPDATE suppliers 
                SET name=?, gstin=?, contact_person=?, phone=?, email=?, city=?, state=? 
                WHERE id=?
            ");

            $stmt->bind_param(
                "sssssssi",
                $name,
                $gstin,
                $contact,
                $phone,
                $email,
                $city,
                $state,
                $id
            );

            $stmt->execute();
            $stmt->close();

            flash("Updated.");

        }

        /* ================= INSERT ================= */
        else {

            $stmt = $conn->prepare("
                INSERT INTO suppliers(name,gstin,contact_person,phone,email,city,state)
                VALUES (?,?,?,?,?,?,?)
            ");

            $stmt->bind_param(
                "sssssss",
                $name,
                $gstin,
                $contact,
                $phone,
                $email,
                $city,
                $state
            );

            $stmt->execute();
            $stmt->close();

            flash("Added.");
        }

    } catch (Throwable $e) {
        flash("Error: " . $e->getMessage(), "danger");
    }

    header("Location: suppliers.php");
    exit;
}

/* ================= FETCH ================= */
$rows = [];
$res = $conn->query("SELECT * FROM suppliers ORDER BY reliability_score DESC");

while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
}

/* ================= EDIT ================= */
$editing = null;

if (!empty($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$pageTitle = 'Suppliers';
$breadcrumbs = [['label' => 'Suppliers']];

include 'includes/header.php';
?>

<!-- ================= UI ================= -->

<div class="row g-3">

    <!-- FORM -->
    <div class="col-lg-4">

        <div class="card">
            <div class="card-header">
                <?= $editing ? 'Edit Supplier' : 'Add Supplier' ?>
            </div>

            <div class="card-body">

                <form method="post" class="row g-2">

                    <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
                    <input type="hidden" name="_action" value="save">

                    <div class="col-12">
                        <label class="form-label">Name</label>
                        <input name="name" class="form-control" required
                               value="<?= h($editing['name'] ?? '') ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">GSTIN</label>
                        <input name="gstin" class="form-control"
                               value="<?= h($editing['gstin'] ?? '') ?>">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Contact</label>
                        <input name="contact_person" class="form-control"
                               value="<?= h($editing['contact_person'] ?? '') ?>">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Phone</label>
                        <input name="phone" class="form-control"
                               value="<?= h($editing['phone'] ?? '') ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Email</label>
                        <input name="email" type="email" class="form-control"
                               value="<?= h($editing['email'] ?? '') ?>">
                    </div>

                    <div class="col-6">
                        <label class="form-label">City</label>
                        <input name="city" class="form-control"
                               value="<?= h($editing['city'] ?? '') ?>">
                    </div>

                    <div class="col-6">
                        <label class="form-label">State</label>
                        <input name="state" class="form-control"
                               value="<?= h($editing['state'] ?? '') ?>">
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
            <div class="card-header">All Suppliers</div>

            <div class="card-body">

                <table class="table table-sm">

                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>City</th>
                        <th>Phone</th>
                        <th>GSTIN</th>
                        <th>Score</th>
                        <th></th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($rows as $r): ?>
                        <tr>

                            <td><?= h($r['name']) ?></td>
                            <td><?= h($r['city']) ?></td>
                            <td><?= h($r['phone']) ?></td>
                            <td><?= h($r['gstin']) ?></td>

                            <td>
                                <span class="badge bg-primary">
                                    <?= number_format($r['reliability_score'], 1) ?>
                                </span>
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