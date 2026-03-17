<?php
session_start();
require_once __DIR__ . '/db.php';
requireLogin();

// Get unread alerts count
$alertCount = 0;
$alertResult = $conn->query("SELECT COUNT(*) as cnt FROM alerts WHERE is_read = 0");
if ($alertResult) {
    $alertCount = $alertResult->fetch_assoc()['cnt'];
}

// Get stats for sidebar
$expiredCount = $conn->query("SELECT COUNT(*) as cnt FROM products WHERE status='expired'")->fetch_assoc()['cnt'];
$nearExpiryCount = $conn->query("SELECT COUNT(*) as cnt FROM products WHERE status='near_expiry'")->fetch_assoc()['cnt'];

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fresh Inventory <?= isset($pageTitle) ? '— '.$pageTitle : '' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="fas fa-leaf"></i>
        </div>
        <div class="brand-text">
            <span class="brand-name">Fresh</span>
            <span class="brand-sub">Inventory</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="index.php" class="nav-item <?= $currentPage=='index' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>
        <a href="products.php" class="nav-item <?= $currentPage=='products' ? 'active' : '' ?>">
            <i class="fas fa-boxes-stacked"></i>
            <span>Products</span>
        </a>
        <a href="add_product.php" class="nav-item <?= $currentPage=='add_product' ? 'active' : '' ?>">
            <i class="fas fa-plus-circle"></i>
            <span>Add Product</span>
        </a>
        <a href="stock_intake.php" class="nav-item <?= $currentPage=='stock_intake' ? 'active' : '' ?>">
            <i class="fas fa-truck-loading"></i>
            <span>Stock Intake</span>
        </a>
        <a href="categories.php" class="nav-item <?= $currentPage=='categories' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i>
            <span>Categories</span>
        </a>

        <div class="nav-section-label">Monitoring</div>
        <a href="expiry_tracker.php" class="nav-item <?= $currentPage=='expiry_tracker' ? 'active' : '' ?>">
            <i class="fas fa-clock"></i>
            <span>Expiry Tracker</span>
            <?php if($expiredCount + $nearExpiryCount > 0): ?>
            <span class="nav-badge danger"><?= $expiredCount + $nearExpiryCount ?></span>
            <?php endif; ?>
        </a>
        <a href="alerts.php" class="nav-item <?= $currentPage=='alerts' ? 'active' : '' ?>">
            <i class="fas fa-bell"></i>
            <span>Alerts</span>
            <?php if($alertCount > 0): ?>
            <span class="nav-badge"><?= $alertCount ?></span>
            <?php endif; ?>
        </a>
        <a href="logs.php" class="nav-item <?= $currentPage=='logs' ? 'active' : '' ?>">
            <i class="fas fa-history"></i>
            <span>Activity Logs</span>
        </a>

        <div class="nav-section-label">Reports</div>
        <a href="reports.php" class="nav-item <?= $currentPage=='reports' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name'] ?? 'A', 0, 1)) ?></div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></div>
                <div class="user-role"><?= htmlspecialchars($_SESSION['role'] ?? 'admin') ?></div>
            </div>
        </div>
        <a href="logout.php" class="logout-btn" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>

<!-- Main content wrapper -->
<div class="main-wrapper">
    <!-- Top bar -->
    <header class="topbar">
        <button class="menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="topbar-title"><?= $pageTitle ?? 'Dashboard' ?></div>
        <div class="topbar-actions">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search products..." id="globalSearch" onkeyup="globalSearchHandler(this.value)" autocomplete="off">
            <div class="search-results-dropdown" id="searchDropdown"></div>
            </div>
            <a href="alerts.php" class="topbar-alert-btn">
                <i class="fas fa-bell"></i>
                <?php if($alertCount > 0): ?>
                <span class="alert-dot"><?= $alertCount ?></span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <!-- Flash messages -->
    <?php if(isset($_SESSION['success'])): ?>
    <div class="flash flash-success">
        <i class="fas fa-check-circle"></i> <?= $_SESSION['success'] ?>
        <?php unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
    <div class="flash flash-error">
        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error'] ?>
        <?php unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>

    <main class="main-content">