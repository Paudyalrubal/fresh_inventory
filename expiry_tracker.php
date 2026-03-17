<?php
$pageTitle = 'Expiry Tracker';
require_once 'includes/header.php';

$filter = $_GET['filter'] ?? 'all';

$whereMap = [
    'expired' => "p.status = 'expired'",
    'near_expiry' => "p.status = 'near_expiry'",
    'this_week' => "p.expiry_date >= CURDATE() AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
    'this_month' => "p.expiry_date >= CURDATE() AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)",
    'all' => "p.status != 'inactive'",
];

$where = $whereMap[$filter] ?? $whereMap['all'];

$products = $conn->query("
    SELECT p.*, c.name as category_name,
    DATEDIFF(p.expiry_date, CURDATE()) as days_left
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE $where
    ORDER BY p.expiry_date ASC
");

// Counts for tabs
$expiredCount = $conn->query("SELECT COUNT(*) as c FROM products WHERE status='expired'")->fetch_assoc()['c'];
$nearCount = $conn->query("SELECT COUNT(*) as c FROM products WHERE status='near_expiry'")->fetch_assoc()['c'];
$weekCount = $conn->query("SELECT COUNT(*) as c FROM products WHERE expiry_date >= CURDATE() AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch_assoc()['c'];
?>

<div class="page-header">
    <div>
        <h1>Expiry Tracker</h1>
        <p>Monitor product expiration dates and take action on time</p>
    </div>
</div>

<!-- Alert Summary -->
<?php if($expiredCount > 0 || $nearCount > 0): ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">
    <?php if($expiredCount > 0): ?>
    <div style="background:#fff1f2;border:1.5px solid #fecdd3;border-radius:var(--radius);padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;background:#fee2e2;border-radius:12px;display:grid;place-items:center;font-size:1.3rem;color:var(--danger);flex-shrink:0;">
            <i class="fas fa-skull-crossbones"></i>
        </div>
        <div>
            <div style="font-size:1.4rem;font-family:var(--font-head);font-weight:800;color:var(--danger);"><?= $expiredCount ?> Products Expired</div>
            <div style="font-size:0.82rem;color:#991b1b;margin-top:2px;">These should be removed from shelves immediately</div>
        </div>
    </div>
    <?php endif; ?>
    <?php if($nearCount > 0): ?>
    <div style="background:#fffbeb;border:1.5px solid #fde68a;border-radius:var(--radius);padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;background:#fef9c3;border-radius:12px;display:grid;place-items:center;font-size:1.3rem;color:#a16207;flex-shrink:0;">
            <i class="fas fa-clock"></i>
        </div>
        <div>
            <div style="font-size:1.4rem;font-family:var(--font-head);font-weight:800;color:#a16207;"><?= $nearCount ?> Near Expiry</div>
            <div style="font-size:0.82rem;color:#a16207;margin-top:2px;">Consider promotions or early removal</div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Filter Tabs -->
<div class="filters-row" style="margin-bottom:20px;">
    <a href="expiry_tracker.php?filter=all" class="filter-badge <?= $filter==='all'?'active':'' ?>">All Products</a>
    <a href="expiry_tracker.php?filter=expired" class="filter-badge expired-filter <?= $filter==='expired'?'active':'' ?>">
        Expired <?php if($expiredCount): ?><span style="background:rgba(255,255,255,.3);padding:1px 6px;border-radius:10px;margin-left:4px;font-size:0.68rem;"><?= $expiredCount ?></span><?php endif; ?>
    </a>
    <a href="expiry_tracker.php?filter=near_expiry" class="filter-badge near-filter <?= $filter==='near_expiry'?'active':'' ?>">
        Near Expiry <?php if($nearCount): ?><span style="background:rgba(0,0,0,.1);padding:1px 6px;border-radius:10px;margin-left:4px;font-size:0.68rem;"><?= $nearCount ?></span><?php endif; ?>
    </a>
    <a href="expiry_tracker.php?filter=this_week" class="filter-badge <?= $filter==='this_week'?'active':'' ?>">
        This Week <?php if($weekCount): ?><span style="background:rgba(255,255,255,.3);padding:1px 6px;border-radius:10px;margin-left:4px;font-size:0.68rem;"><?= $weekCount ?></span><?php endif; ?>
    </a>
    <a href="expiry_tracker.php?filter=this_month" class="filter-badge <?= $filter==='this_month'?'active':'' ?>">This Month</a>
</div>

<!-- Products Grid View -->
<?php if($products->num_rows === 0): ?>
<div class="card">
    <div class="empty-state">
        <i class="fas fa-check-circle" style="color:var(--primary);"></i>
        <h3>No products to show</h3>
        <p>Your inventory is in great shape for this filter!</p>
    </div>
</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px;">
    <?php while($p = $products->fetch_assoc()):
        $daysLeft = (int)$p['days_left'];
        $totalDays = $p['manufacture_date'] ? (strtotime($p['expiry_date']) - strtotime($p['manufacture_date'])) / 86400 : 365;
        $daysUsed = $p['manufacture_date'] ? (time() - strtotime($p['manufacture_date'])) / 86400 : ($totalDays - max(0, $daysLeft));
        $freshPct = $totalDays > 0 ? min(100, max(0, ($daysUsed / $totalDays) * 100)) : 50;
        $fillClass = $daysLeft < 0 ? 'danger' : ($daysLeft <= 7 ? 'warning' : 'safe');
        $cardBg = $daysLeft < 0 ? '#fff1f2' : ($daysLeft <= 7 ? '#fffbeb' : '#f0fdf4');
        $borderColor = $daysLeft < 0 ? '#fecdd3' : ($daysLeft <= 7 ? '#fde68a' : '#bbf7d0');
    ?>
    <div style="background:<?= $cardBg ?>;border:1.5px solid <?= $borderColor ?>;border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow);">
        <!-- Product image -->
        <div style="position:relative;height:160px;background:#e2e8f0;overflow:hidden;">
            <?php if($p['image']): ?>
                <img src="uploads/<?= htmlspecialchars($p['image']) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
            <?php else: ?>
                <div style="height:100%;display:grid;place-items:center;color:#94a3b8;flex-direction:column;">
                    <i class="fas fa-box-open" style="font-size:3rem;"></i>
                </div>
            <?php endif; ?>
            <!-- Status badge overlay -->
            <div style="position:absolute;top:10px;right:10px;">
                <?php
                $badges = ['active'=>'badge-active','expired'=>'badge-expired','near_expiry'=>'badge-near'];
                $labels = ['active'=>'Active','expired'=>'EXPIRED','near_expiry'=>'Near Expiry'];
                ?>
                <span class="badge <?= $badges[$p['status']] ?? '' ?>"><?= $labels[$p['status']] ?? $p['status'] ?></span>
            </div>
        </div>

        <div style="padding:16px;">
            <div style="font-family:var(--font-head);font-weight:700;font-size:1rem;margin-bottom:4px;"><?= htmlspecialchars($p['name']) ?></div>
            <div style="font-size:0.78rem;color:#64748b;margin-bottom:12px;"><?= htmlspecialchars($p['category_name'] ?? '—') ?> · <?= $p['quantity'] ?> <?= $p['unit'] ?></div>

            <!-- Expiry progress bar -->
            <div class="expiry-bar" style="margin-bottom:8px;">
                <div class="expiry-progress">
                    <div class="expiry-fill <?= $fillClass ?>" style="width:<?= $freshPct ?>%"></div>
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-size:0.75rem;color:#64748b;">Expires: <strong><?= $p['expiry_date'] ? date('d M Y', strtotime($p['expiry_date'])) : '—' ?></strong></div>
                    <?php if($daysLeft < 0): ?>
                        <div style="font-size:0.78rem;font-weight:800;color:var(--danger);">⚠ Expired <?= abs($daysLeft) ?> days ago</div>
                    <?php elseif($daysLeft == 0): ?>
                        <div style="font-size:0.78rem;font-weight:800;color:var(--danger);">⚠ Expires TODAY</div>
                    <?php elseif($daysLeft == 1): ?>
                        <div style="font-size:0.78rem;font-weight:800;color:#a16207;">⚠ Expires TOMORROW</div>
                    <?php else: ?>
                        <div style="font-size:0.78rem;color:<?= $daysLeft <= 7 ? '#a16207' : '#64748b' ?>;font-weight:<?= $daysLeft <= 7 ? '700' : '400' ?>;"><?= $daysLeft ?> days remaining</div>
                    <?php endif; ?>
                </div>
                <div style="display:flex;gap:6px;">
                    <a href="view_product.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-icon btn-sm" title="View"><i class="fas fa-eye"></i></a>
                    <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-icon btn-sm" title="Edit"><i class="fas fa-pencil"></i></a>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
