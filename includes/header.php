<?php
if (!isset($pageTitle)) {
    $pageTitle = 'WholesaleIQ';
}

$userName = $_SESSION['user_name'] ?? 'User';
$userRole = $_SESSION['user_role'] ?? 'staff';
$userInitials = $_SESSION['user_initials'] ?? 'U';

$current = basename($_SERVER['PHP_SELF']);
?>

<!doctype html>
<html lang="en">

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title><?= $pageTitle ?> — WholesaleIQ</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="/wholesaleiq/css/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>

<body>

<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar">

    <!-- BRAND -->
    <div class="brand">
        <div class="brand-logo">W</div>
        <div>
            <div class="brand-name">WholesaleIQ</div>
            <div class="brand-tag">Order smarter. Profit more.</div>
    
        </div>
    </div>

    <!-- MAIN -->
    <div class="nav-section">Main</div>

    <a class="nav-link <?= $current=='index.php'?'active':'' ?>" href="/wholesaleiq/index.php">
        <i class="bi bi-grid"></i> Dashboard
    </a>

    <a class="nav-link" href="/wholesaleiq/products.php">
        <i class="bi bi-box"></i> Products
    </a>

    <a class="nav-link" href="/wholesaleiq/inventory.php">
        <i class="bi bi-stack"></i> Inventory
    </a>

    <a class="nav-link" href="/wholesaleiq/purchase_orders.php">
        <i class="bi bi-cart"></i> Purchase Orders
    </a>

    <a class="nav-link" href="/wholesaleiq/sales_orders.php">
        <i class="bi bi-receipt"></i> Sales Orders
    </a>

    <a class="nav-link" href="/wholesaleiq/suppliers.php">
        <i class="bi bi-truck"></i> Suppliers
    </a>

    <!-- AI FEATURES -->
    <div class="nav-section">AI Features</div>

    <a class="nav-link <?= $current=='demand_forecast.php'?'active':'' ?>" href="/wholesaleiq/demand_forecast.php">
        <i class="bi bi-graph-up-arrow"></i> DemandPulse
    </a>

    <a class="nav-link <?= $current=='smart_bundle.php'?'active':'' ?>" href="/wholesaleiq/smart_bundle.php">
        <i class="bi bi-diagram-3"></i> SmartBundle
    </a>

    <a class="nav-link <?= $current=='supplier_score.php'?'active':'' ?>" href="/wholesaleiq/supplier_score.php">
        <i class="bi bi-speedometer2"></i> SupplierScore
    </a>

    <!-- ✅ FIXED: AuditTrail -->
    <a class="nav-link <?= $current=='audit_trail.php'?'active':'' ?>" href="/wholesaleiq/audit_trail.php">
        <i class="bi bi-clock-history"></i> AuditTrail
    </a>

   <a href="/wholesaleiq/logout.php" class="btn btn-danger btn-sm">
  Logout
</a>
</aside>

<!-- MAIN CONTENT -->
<main class="content">

<!-- TOPBAR -->
<div class="topbar">

    <div>
        <div class="greet">Hello, <?= htmlspecialchars($userName) ?></div>
        <div class="text-muted small"><?= htmlspecialchars($pageTitle) ?></div>
    </div>

    <div class="user-chip">
        <div class="avatar"><?= htmlspecialchars($userInitials) ?></div>

        <div class="ms-2">
            <div class="small fw-semibold"><?= htmlspecialchars($userName) ?></div>
            <div class="small text-muted"><?= htmlspecialchars($userRole) ?></div>
        </div>
    </div>

</div>