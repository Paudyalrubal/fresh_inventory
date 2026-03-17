<?php
$pageTitle = 'Alerts';
require_once 'includes/header.php';

// Auto-generate alerts for expired/near_expiry products
$conn->query("DELETE FROM alerts WHERE product_id NOT IN (SELECT id FROM products)");

$expired_prods = $conn->query("SELECT id, name FROM products WHERE status='expired'");
while ($ep = $expired_prods->fetch_assoc()) {
    $exists = $conn->prepare("SELECT id FROM alerts WHERE product_id=? AND alert_type='expired' AND is_read=0");
    $exists->bind_param("i", $ep['id']); $exists->execute();
    if ($exists->get_result()->num_rows === 0) {
        $ins = $conn->prepare("INSERT INTO alerts (product_id, alert_type, message) VALUES (?,?,?)");
        $msg = "'{$ep['name']}' has expired and should be removed from shelves immediately.";
        $ins->bind_param("iss", $ep['id'], 'expired', $msg);
        $ins->execute();
    }
}
$near_prods = $conn->query("SELECT id, name, expiry_date, DATEDIFF(expiry_date, CURDATE()) as dl FROM products WHERE status='near_expiry'");
while ($np = $near_prods->fetch_assoc()) {
    $exists = $conn->prepare("SELECT id FROM alerts WHERE product_id=? AND alert_type='near_expiry' AND is_read=0");
    $exists->bind_param("i", $np['id']); $exists->execute();
    if ($exists->get_result()->num_rows === 0) {
        $ins = $conn->prepare("INSERT INTO alerts (product_id, alert_type, message) VALUES (?,?,?)");
        $msg = "'{$np['name']}' expires in {$np['dl']} day(s) on " . date('d M Y', strtotime($np['expiry_date'])) . ".";
        $ins->bind_param("iss", $np['id'], 'near_expiry', $msg);
        $ins->execute();
    }
}

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    $conn->query("UPDATE alerts SET is_read = 1");
    $_SESSION['success'] = 'All alerts marked as read.';
    header('Location: alerts.php'); exit;
}

$alerts = $conn->query("
    SELECT a.*, p.name as product_name, p.image as product_image
    FROM alerts a
    LEFT JOIN products p ON a.product_id = p.id
    ORDER BY a.is_read ASC, a.created_at DESC
");
?>

<div class="page-header">
    <div>
        <h1>Alerts</h1>
        <p>Expiry and inventory warnings</p>
    </div>
    <a href="alerts.php?mark_all_read=1" class="btn btn-secondary"><i class="fas fa-check-double"></i> Mark All Read</a>
</div>

<?php if($alerts->num_rows === 0): ?>
<div class="card">
    <div class="empty-state">
        <i class="fas fa-bell-slash" style="color:var(--primary);"></i>
        <h3>No alerts</h3>
        <p>Your inventory is in good shape!</p>
    </div>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:10px;">
    <?php while($alert = $alerts->fetch_assoc()):
        $isExpired = $alert['alert_type'] === 'expired';
        $bg = $alert['is_read'] ? 'var(--surface-2)' : ($isExpired ? '#fff1f2' : '#fffbeb');
        $border = $alert['is_read'] ? 'var(--border)' : ($isExpired ? '#fecdd3' : '#fde68a');
        $icon = $isExpired ? 'fa-skull-crossbones' : 'fa-clock';
        $iconColor = $isExpired ? 'var(--danger)' : '#a16207';
    ?>
    <div style="background:<?= $bg ?>;border:1.5px solid <?= $border ?>;border-radius:var(--radius);padding:16px;display:flex;align-items:flex-start;gap:14px;opacity:<?= $alert['is_read'] ? '.65' : '1' ?>;">
        <div style="width:42px;height:42px;background:<?= $isExpired ? '#fee2e2' : '#fef9c3' ?>;border-radius:10px;display:grid;place-items:center;font-size:1.1rem;color:<?= $iconColor ?>;flex-shrink:0;">
            <i class="fas <?= $icon ?>"></i>
        </div>
        <div style="flex:1;">
            <div style="font-weight:600;font-size:0.9rem;margin-bottom:3px;"><?= htmlspecialchars($alert['message'] ?? '') ?></div>
            <div style="font-size:0.75rem;color:var(--text-muted);"><?= date('d M Y H:i', strtotime($alert['created_at'])) ?></div>
        </div>
        <?php if($alert['product_image']): ?>
        <img src="uploads/<?= htmlspecialchars($alert['product_image']) ?>" style="width:42px;height:42px;object-fit:cover;border-radius:8px;flex-shrink:0;" alt="">
        <?php endif; ?>
        <a href="view_product.php?id=<?= $alert['product_id'] ?>" class="btn btn-secondary btn-sm" style="flex-shrink:0;">
            <i class="fas fa-eye"></i> View
        </a>
    </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
