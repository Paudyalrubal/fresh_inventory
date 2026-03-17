<?php
$pageTitle = 'Dashboard';
require_once 'includes/header.php';

// Stats
$totalProducts = $conn->query("SELECT COUNT(*) as c FROM products WHERE status != 'inactive'")->fetch_assoc()['c'];
$expiredProducts = $conn->query("SELECT COUNT(*) as c FROM products WHERE status = 'expired'")->fetch_assoc()['c'];
$nearExpiryProducts = $conn->query("SELECT COUNT(*) as c FROM products WHERE status = 'near_expiry'")->fetch_assoc()['c'];
$activeProducts = $conn->query("SELECT COUNT(*) as c FROM products WHERE status = 'active'")->fetch_assoc()['c'];
$totalCategories = $conn->query("SELECT COUNT(*) as c FROM categories")->fetch_assoc()['c'];
$totalValue = $conn->query("SELECT SUM(quantity * price) as v FROM products WHERE status != 'inactive'")->fetch_assoc()['v'] ?? 0;

// Recent products
$recentProducts = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC LIMIT 8");

// Expiring soon (next 7 days)
$expiringSoon = $conn->query("
    SELECT p.*, c.name as category_name,
    DATEDIFF(p.expiry_date, CURDATE()) as days_left
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.expiry_date >= CURDATE() AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    AND p.status != 'inactive'
    ORDER BY p.expiry_date ASC
    LIMIT 6
");

// Category counts for donut
$catStats = $conn->query("
    SELECT c.name, COUNT(p.id) as cnt
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.status != 'inactive'
    GROUP BY c.id
    ORDER BY cnt DESC
    LIMIT 6
");
$catData = []; $catLabels = [];
while ($row = $catStats->fetch_assoc()) {
    $catData[] = (int)$row['cnt'];
    $catLabels[] = $row['name'];
}
?>

<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p>Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>! Here's your inventory overview.</p>
    </div>
    <a href="add_product.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Product
    </a>
</div>

<!-- Stats -->
<div class="stats-grid">
    <a href="products.php" class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-boxes-stacked"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $totalProducts ?></div>
            <div class="stat-label">Total Products</div>
            <div class="stat-sub"><?= $totalCategories ?> categories</div>
        </div>
    </a>
    <a href="products.php?filter=active" class="stat-card">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $activeProducts ?></div>
            <div class="stat-label">Active & Fresh</div>
            <div class="stat-sub">In good condition</div>
        </div>
    </a>
    <a href="expiry_tracker.php?filter=near_expiry" class="stat-card">
        <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $nearExpiryProducts ?></div>
            <div class="stat-label">Near Expiry</div>
            <div class="stat-sub">Needs attention</div>
        </div>
    </a>
    <a href="expiry_tracker.php?filter=expired" class="stat-card">
        <div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $expiredProducts ?></div>
            <div class="stat-label">Expired</div>
            <div class="stat-sub text-danger">Remove from shelf</div>
        </div>
    </a>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-sterling-sign"></i></div>
        <div class="stat-body">
            <div class="stat-value">£<?= number_format($totalValue, 0) ?></div>
            <div class="stat-label">Total Stock Value</div>
            <div class="stat-sub">Retail price</div>
        </div>
    </div>
</div>

<!-- Main Grid -->
<div class="dashboard-grid">
    <!-- Recent Products -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-clock" style="color:var(--primary);margin-right:8px;"></i>Recently Added</h2>
            <a href="products.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Qty</th>
                        <th>Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($p = $recentProducts->fetch_assoc()): 
                        $daysLeft = (strtotime($p['expiry_date']) - time()) / 86400;
                    ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <?php if($p['image']): ?>
                                    <img src="uploads/<?= htmlspecialchars($p['image']) ?>" class="product-img" alt="">
                                <?php else: ?>
                                    <div class="product-img-placeholder"><i class="fas fa-box"></i></div>
                                <?php endif; ?>
                                <div>
                                    <div style="font-weight:600;"><?= htmlspecialchars($p['name']) ?></div>
                                    <div style="font-size:0.75rem;color:#94a3b8;"><?= htmlspecialchars($p['sku'] ?? '') ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($p['category_name'] ?? '—') ?></td>
                        <td><strong><?= $p['quantity'] ?></strong> <span style="color:#94a3b8;"><?= $p['unit'] ?></span></td>
                        <td>
                            <?php if($p['expiry_date']): ?>
                                <div style="font-size:0.82rem;"><?= date('d M Y', strtotime($p['expiry_date'])) ?></div>
                                <?php if($daysLeft < 0): ?>
                                    <div style="font-size:0.72rem;color:var(--danger);font-weight:700;">EXPIRED</div>
                                <?php elseif($daysLeft <= 7): ?>
                                    <div style="font-size:0.72rem;color:#a16207;font-weight:700;"><?= (int)$daysLeft ?>d left</div>
                                <?php endif; ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $badges = ['active'=>'badge-active','expired'=>'badge-expired','near_expiry'=>'badge-near','inactive'=>'badge-inactive'];
                            $labels = ['active'=>'Active','expired'=>'Expired','near_expiry'=>'Near Expiry','inactive'=>'Inactive'];
                            ?>
                            <span class="badge <?= $badges[$p['status']] ?? 'badge-inactive' ?>">
                                <?= $labels[$p['status']] ?? $p['status'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sidebar widgets -->
    <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- Donut chart -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-chart-pie" style="color:var(--primary);margin-right:8px;"></i>By Category</h2>
            </div>
            <div class="card-body">
                <div class="donut-wrap">
                    <svg id="donutChart" viewBox="0 0 120 120" class="donut-svg" width="120" height="120"></svg>
                    <div class="donut-legend" id="donutLegend"></div>
                </div>
            </div>
        </div>

        <!-- Expiring Soon -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-fire" style="color:var(--accent);margin-right:8px;"></i>Expiring Soon</h2>
                <a href="expiry_tracker.php" class="btn btn-secondary btn-sm">View All</a>
            </div>
            <div class="card-body" style="padding:12px;">
                <?php if($expiringSoon->num_rows === 0): ?>
                    <div style="text-align:center;padding:24px;color:#94a3b8;">
                        <i class="fas fa-check-circle" style="font-size:1.8rem;color:var(--primary);display:block;margin-bottom:8px;"></i>
                        No products expiring in the next 7 days!
                    </div>
                <?php else: ?>
                    <?php while($ep = $expiringSoon->fetch_assoc()): ?>
                    <a href="view_product.php?id=<?= $ep['id'] ?>" style="text-decoration:none;">
                    <div style="display:flex;align-items:center;gap:10px;padding:10px 8px;border-radius:10px;transition:.15s;color:inherit;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                        <?php if($ep['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($ep['image']) ?>" style="width:38px;height:38px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;flex-shrink:0;" alt="">
                        <?php else: ?>
                            <div style="width:38px;height:38px;background:#f1f5f9;border-radius:8px;display:grid;place-items:center;flex-shrink:0;"><i class="fas fa-box" style="color:#94a3b8;"></i></div>
                        <?php endif; ?>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:600;font-size:0.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($ep['name']) ?></div>
                            <div style="font-size:0.75rem;color:<?= $ep['days_left'] <= 2 ? 'var(--danger)' : '#a16207' ?>;font-weight:700;">
                                <?= $ep['days_left'] == 0 ? 'Expires TODAY' : ($ep['days_left'] == 1 ? 'Expires TOMORROW' : 'Expires in '.$ep['days_left'].' days') ?>
                            </div>
                        </div>
                        <?php if($ep['days_left'] <= 2): ?>
                            <i class="fas fa-exclamation-circle" style="color:var(--danger);"></i>
                        <?php else: ?>
                            <i class="fas fa-exclamation-triangle" style="color:var(--warning);"></i>
                        <?php endif; ?>
                    </div>
                    </a>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<button class="scroll-top" title="Back to top"><i class="fas fa-arrow-up"></i></button>

<script>
// Draw donut
const catData = <?= json_encode($catData) ?>;
const catLabels = <?= json_encode($catLabels) ?>;
const colors = ['#00c896','#ff6b35','#3498db','#ffc107','#ff4757','#9b59b6'];
drawDonut('donutChart', catData, colors);

// Build legend
const legend = document.getElementById('donutLegend');
catLabels.forEach((label, i) => {
    if (catData[i] > 0) {
        legend.innerHTML += `<div class="legend-item"><div class="legend-dot" style="background:${colors[i]}"></div>${label}<span class="legend-val">${catData[i]}</span></div>`;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
