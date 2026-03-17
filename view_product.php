<?php
$pageTitle = 'View Product';
require_once 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: products.php'); exit; }

$stmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) { $_SESSION['error'] = 'Product not found.'; header('Location: products.php'); exit; }

$daysLeft = $p['expiry_date'] ? (strtotime($p['expiry_date']) - time()) / 86400 : null;
$totalDays = ($p['manufacture_date'] && $p['expiry_date']) ? (strtotime($p['expiry_date']) - strtotime($p['manufacture_date'])) / 86400 : 365;
$daysUsed = $p['manufacture_date'] ? (time() - strtotime($p['manufacture_date'])) / 86400 : ($totalDays - max(0, $daysLeft ?? 0));
$freshPct = $totalDays > 0 ? min(100, max(0, ($daysUsed / $totalDays) * 100)) : 50;

// Recent logs for this product
$logs = $conn->prepare("SELECT * FROM inventory_logs WHERE product_id = ? ORDER BY created_at DESC LIMIT 10");
$logs->bind_param("i", $id);
$logs->execute();
$logs = $logs->get_result();

$pageTitle = htmlspecialchars($p['name']);
?>

<div class="page-header">
    <div>
        <h1><?= htmlspecialchars($p['name']) ?></h1>
        <p>Product details and inventory information</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="edit_product.php?id=<?= $id ?>" class="btn btn-primary"><i class="fas fa-pencil"></i> Edit</a>
        <a href="products.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;">

    <!-- Main Info -->
    <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- Product overview -->
        <div class="card">
            <div class="card-body">
                <div style="display:flex;gap:24px;align-items:flex-start;flex-wrap:wrap;">
                    <!-- Image -->
                    <div style="flex-shrink:0;">
                        <?php if($p['image']): ?>
                            <img src="uploads/<?= htmlspecialchars($p['image']) ?>"
                                 style="width:180px;height:180px;object-fit:cover;border-radius:16px;border:2px solid var(--border);box-shadow:var(--shadow-lg);" alt="">
                        <?php else: ?>
                            <div style="width:180px;height:180px;background:var(--bg);border-radius:16px;border:2px dashed var(--border);display:grid;place-items:center;color:var(--text-muted);">
                                <div style="text-align:center;">
                                    <i class="fas fa-box" style="font-size:2.5rem;display:block;margin-bottom:8px;"></i>
                                    <span style="font-size:0.78rem;">No image</span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Details -->
                    <div style="flex:1;min-width:200px;">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;flex-wrap:wrap;">
                            <?php
                            $badges = ['active'=>'badge-active','expired'=>'badge-expired','near_expiry'=>'badge-near','inactive'=>'badge-inactive'];
                            $labels = ['active'=>'Active','expired'=>'Expired','near_expiry'=>'Near Expiry','inactive'=>'Inactive'];
                            ?>
                            <span class="badge <?= $badges[$p['status']] ?? '' ?>"><?= $labels[$p['status']] ?? $p['status'] ?></span>
                            <?php if($p['category_name']): ?>
                            <span style="background:var(--primary-light);color:var(--primary-dark);padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;"><?= htmlspecialchars($p['category_name']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                            <div>
                                <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:3px;">SKU</div>
                                <div style="font-weight:600;"><?= htmlspecialchars($p['sku'] ?? '—') ?></div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:3px;">Supplier</div>
                                <div style="font-weight:600;"><?= htmlspecialchars($p['supplier'] ?? '—') ?></div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:3px;">Quantity</div>
                                <div style="font-weight:700;font-size:1.2rem;color:var(--primary);"><?= $p['quantity'] ?> <span style="font-size:0.8rem;color:var(--text-secondary);font-weight:400;"><?= $p['unit'] ?></span></div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:3px;">Retail Price</div>
                                <div style="font-weight:700;font-size:1.2rem;">£<?= number_format($p['price'], 2) ?></div>
                            </div>
                            <?php if($p['cost_price']): ?>
                            <div>
                                <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:3px;">Cost Price</div>
                                <div style="font-weight:600;">£<?= number_format($p['cost_price'], 2) ?></div>
                            </div>
                            <?php endif; ?>
                            <?php if($p['barcode']): ?>
                            <div>
                                <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:3px;">Barcode</div>
                                <div style="font-weight:600;"><?= htmlspecialchars($p['barcode']) ?></div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if($p['description']): ?>
                        <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
                            <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:6px;">Description</div>
                            <p style="font-size:0.88rem;color:var(--text-secondary);"><?= nl2br(htmlspecialchars($p['description'])) ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inventory Logs -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-history" style="color:var(--primary);margin-right:8px;"></i>Activity Logs</h2>
            </div>
            <?php if($logs->num_rows === 0): ?>
            <div class="empty-state" style="padding:30px;"><i class="fas fa-history"></i><h3>No activity logged yet</h3></div>
            <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Action</th><th>Qty Change</th><th>Before</th><th>After</th><th>Notes</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php while($log = $logs->fetch_assoc()): ?>
                        <tr>
                            <td><span class="badge <?= $log['action']==='add'?'badge-active':($log['action']==='expired'?'badge-expired':'badge-near') ?>"><?= ucfirst($log['action']) ?></span></td>
                            <td style="font-weight:700;color:<?= $log['quantity_change'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= ($log['quantity_change'] > 0 ? '+' : '') . $log['quantity_change'] ?></td>
                            <td><?= $log['quantity_before'] ?></td>
                            <td><?= $log['quantity_after'] ?></td>
                            <td style="font-size:0.82rem;color:#64748b;"><?= htmlspecialchars($log['notes'] ?? '—') ?></td>
                            <td style="font-size:0.78rem;color:#94a3b8;"><?= date('d M Y H:i', strtotime($log['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Expiry Panel -->
    <div style="display:flex;flex-direction:column;gap:20px;position:sticky;top:calc(var(--topbar-h) + 20px);">

        <div class="card" style="border-color:<?= ($daysLeft !== null && $daysLeft < 0) ? '#fecdd3' : (($daysLeft !== null && $daysLeft <= 7) ? '#fde68a' : 'var(--border)') ?>;">
            <div class="card-header">
                <h2><i class="fas fa-calendar-check" style="color:var(--primary);margin-right:8px;"></i>Expiry Status</h2>
            </div>
            <div class="card-body" style="text-align:center;">
                <?php if($daysLeft !== null): ?>
                    <?php if($daysLeft < 0): ?>
                        <div style="font-size:3rem;margin-bottom:8px;">⛔</div>
                        <div style="font-size:1.6rem;font-family:var(--font-head);font-weight:800;color:var(--danger);">EXPIRED</div>
                        <div style="font-size:0.88rem;color:#991b1b;margin-top:4px;"><?= abs((int)$daysLeft) ?> days ago</div>
                    <?php elseif($daysLeft == 0): ?>
                        <div style="font-size:3rem;margin-bottom:8px;">⚠️</div>
                        <div style="font-size:1.6rem;font-family:var(--font-head);font-weight:800;color:var(--danger);">Today!</div>
                    <?php elseif($daysLeft <= 7): ?>
                        <div style="font-size:3rem;margin-bottom:8px;">⏰</div>
                        <div style="font-size:2rem;font-family:var(--font-head);font-weight:800;color:#a16207;"><?= (int)$daysLeft ?></div>
                        <div style="font-size:0.88rem;color:#a16207;">days remaining</div>
                    <?php else: ?>
                        <div style="font-size:3rem;margin-bottom:8px;">✅</div>
                        <div style="font-size:2rem;font-family:var(--font-head);font-weight:800;color:var(--primary);"><?= (int)$daysLeft ?></div>
                        <div style="font-size:0.88rem;color:var(--text-secondary);">days remaining</div>
                    <?php endif; ?>

                    <div style="margin:16px 0;">
                        <div class="expiry-progress" style="height:10px;border-radius:5px;">
                            <div class="expiry-fill <?= $daysLeft < 0 ? 'danger' : ($daysLeft <= 7 ? 'warning' : 'safe') ?>" style="width:<?= $freshPct ?>%"></div>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:0.72rem;color:#94a3b8;margin-top:4px;">
                            <span>Made</span><span>Expires</span>
                        </div>
                    </div>

                    <div style="background:var(--surface-2);border-radius:10px;padding:12px;text-align:left;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                            <span style="font-size:0.78rem;color:var(--text-muted);">Manufacture Date</span>
                            <span style="font-size:0.82rem;font-weight:600;"><?= $p['manufacture_date'] ? date('d M Y', strtotime($p['manufacture_date'])) : '—' ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                            <span style="font-size:0.78rem;color:var(--text-muted);">Expiry Date</span>
                            <span style="font-size:0.82rem;font-weight:600;"><?= date('d M Y', strtotime($p['expiry_date'])) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;">
                            <span style="font-size:0.78rem;color:var(--text-muted);">Alert Threshold</span>
                            <span style="font-size:0.82rem;font-weight:600;"><?= $p['alert_days'] ?> days before</span>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="padding:20px;"><i class="fas fa-calendar-times"></i><p>No expiry date set</p></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-body" style="display:flex;flex-direction:column;gap:8px;">
                <a href="edit_product.php?id=<?= $id ?>" class="btn btn-primary" style="justify-content:center;">
                    <i class="fas fa-pencil"></i> Edit Product
                </a>
                <a href="delete_product.php?id=<?= $id ?>" class="btn btn-danger btn-delete-confirm" style="justify-content:center;">
                    <i class="fas fa-trash"></i> Delete Product
                </a>
                <a href="products.php" class="btn btn-secondary" style="justify-content:center;">
                    <i class="fas fa-arrow-left"></i> Back to Products
                </a>
            </div>
        </div>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
