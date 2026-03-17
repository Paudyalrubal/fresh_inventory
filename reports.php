<?php
$pageTitle = 'Reports';
require_once 'includes/header.php';

// Stats
$total = $conn->query("SELECT COUNT(*) as c FROM products WHERE status != 'inactive'")->fetch_assoc()['c'];
$expired = $conn->query("SELECT COUNT(*) as c FROM products WHERE status = 'expired'")->fetch_assoc()['c'];
$nearExpiry = $conn->query("SELECT COUNT(*) as c FROM products WHERE status = 'near_expiry'")->fetch_assoc()['c'];
$active = $conn->query("SELECT COUNT(*) as c FROM products WHERE status = 'active'")->fetch_assoc()['c'];
$totalValue = $conn->query("SELECT SUM(quantity * price) as v FROM products WHERE status != 'inactive'")->fetch_assoc()['v'] ?? 0;
$expiredValue = $conn->query("SELECT SUM(quantity * price) as v FROM products WHERE status = 'expired'")->fetch_assoc()['v'] ?? 0;

// Category breakdown
$catReport = $conn->query("
    SELECT c.name,
    COUNT(p.id) as total,
    SUM(CASE WHEN p.status='expired' THEN 1 ELSE 0 END) as expired,
    SUM(CASE WHEN p.status='near_expiry' THEN 1 ELSE 0 END) as near_expiry,
    SUM(p.quantity * p.price) as value
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.status != 'inactive'
    GROUP BY c.id
    ORDER BY total DESC
");

// Products expiring in next 30 days
$expiring30 = $conn->query("
    SELECT p.*, c.name as category_name,
    DATEDIFF(p.expiry_date, CURDATE()) as days_left
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.expiry_date >= CURDATE() AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    AND p.status != 'inactive'
    ORDER BY p.expiry_date ASC
");
?>

<div class="page-header">
    <div>
        <h1>Reports</h1>
        <p>Inventory analysis and expiry reporting</p>
    </div>
</div>

<!-- Summary Cards -->
<div class="stats-grid" style="margin-bottom:28px;">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-boxes-stacked"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $total ?></div>
            <div class="stat-label">Total Products</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $active ?></div>
            <div class="stat-label">Active Products</div>
            <div class="stat-sub"><?= $total > 0 ? round($active/$total*100) : 0 ?>% of inventory</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fas fa-ban"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $expired ?></div>
            <div class="stat-label">Expired Products</div>
            <div class="stat-sub text-danger">£<?= number_format($expiredValue, 2) ?> lost value</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-sterling-sign"></i></div>
        <div class="stat-body">
            <div class="stat-value">£<?= number_format($totalValue, 0) ?></div>
            <div class="stat-label">Total Stock Value</div>
        </div>
    </div>
</div>

<!-- Category Breakdown -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px;">

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-chart-bar" style="color:var(--primary);margin-right:8px;"></i>Category Breakdown</h2>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>Category</th><th>Total</th><th>Expired</th><th>Near Expiry</th><th>Value</th></tr>
                </thead>
                <tbody>
                    <?php while($cat = $catReport->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                        <td><?= $cat['total'] ?></td>
                        <td><?php if($cat['expired'] > 0): ?><span style="color:var(--danger);font-weight:700;"><?= $cat['expired'] ?></span><?php else: ?>0<?php endif; ?></td>
                        <td><?php if($cat['near_expiry'] > 0): ?><span style="color:#a16207;font-weight:700;"><?= $cat['near_expiry'] ?></span><?php else: ?>0<?php endif; ?></td>
                        <td style="font-weight:600;">£<?= number_format($cat['value'] ?? 0, 2) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Inventory Health -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-heartbeat" style="color:var(--primary);margin-right:8px;"></i>Inventory Health</h2>
        </div>
        <div class="card-body">
            <?php
            $healthItems = [
                ['Active', $active, '#00c896'],
                ['Near Expiry', $nearExpiry, '#ffc107'],
                ['Expired', $expired, '#ff4757'],
            ];
            $maxVal = max(array_column($healthItems, 1)) ?: 1;
            ?>
            <?php foreach($healthItems as $item): ?>
            <div style="margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                    <span style="font-size:0.85rem;font-weight:600;"><?= $item[0] ?></span>
                    <span style="font-size:0.85rem;font-weight:700;"><?= $item[1] ?></span>
                </div>
                <div style="background:var(--border);height:10px;border-radius:5px;overflow:hidden;">
                    <div style="width:<?= $total > 0 ? round($item[1]/$total*100) : 0 ?>%;height:100%;background:<?= $item[2] ?>;border-radius:5px;transition:width .8s ease;"></div>
                </div>
                <div style="font-size:0.72rem;color:var(--text-muted);margin-top:3px;"><?= $total > 0 ? round($item[1]/$total*100) : 0 ?>% of total</div>
            </div>
            <?php endforeach; ?>

            <div style="background:var(--surface-2);border-radius:10px;padding:14px;margin-top:20px;text-align:center;">
                <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:4px;">Waste Risk Score</div>
                <?php
                $riskScore = $total > 0 ? round((($expired + $nearExpiry) / $total) * 100) : 0;
                $riskColor = $riskScore < 10 ? 'var(--success)' : ($riskScore < 30 ? '#a16207' : 'var(--danger)');
                $riskLabel = $riskScore < 10 ? 'Low Risk' : ($riskScore < 30 ? 'Medium Risk' : 'High Risk');
                ?>
                <div style="font-size:2.5rem;font-family:var(--font-head);font-weight:800;color:<?= $riskColor ?>;"><?= $riskScore ?>%</div>
                <div style="font-size:0.82rem;color:<?= $riskColor ?>;font-weight:600;"><?= $riskLabel ?></div>
            </div>
        </div>
    </div>

</div>

<!-- Products Expiring in 30 Days -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-calendar-week" style="color:var(--accent);margin-right:8px;"></i>Expiring in Next 30 Days</h2>
        <a href="expiry_tracker.php?filter=this_month" class="btn btn-secondary btn-sm">Full View</a>
    </div>
    <?php if($expiring30->num_rows === 0): ?>
    <div class="empty-state"><i class="fas fa-check-circle" style="color:var(--primary);"></i><h3>No products expiring in the next 30 days</h3></div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Product</th><th>Category</th><th>Qty</th><th>Expiry Date</th><th>Days Left</th><th>Retail Value</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php while($p = $expiring30->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if($p['image']): ?>
                                <img src="uploads/<?= htmlspecialchars($p['image']) ?>" class="product-img" alt="">
                            <?php else: ?>
                                <div class="product-img-placeholder"><i class="fas fa-box"></i></div>
                            <?php endif; ?>
                            <strong><?= htmlspecialchars($p['name']) ?></strong>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($p['category_name'] ?? '—') ?></td>
                    <td><?= $p['quantity'] ?> <?= $p['unit'] ?></td>
                    <td><?= date('d M Y', strtotime($p['expiry_date'])) ?></td>
                    <td>
                        <span style="font-weight:700;color:<?= $p['days_left'] <= 7 ? 'var(--danger)' : '#a16207' ?>;">
                            <?= $p['days_left'] == 0 ? 'Today!' : $p['days_left'].' days' ?>
                        </span>
                    </td>
                    <td>£<?= number_format($p['quantity'] * $p['price'], 2) ?></td>
                    <td>
                        <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm"><i class="fas fa-pencil"></i> Edit</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
