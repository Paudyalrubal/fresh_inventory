<?php
$pageTitle = 'Activity Logs';
require_once 'includes/header.php';

$logs = $conn->query("
    SELECT l.*, p.name as product_name, p.image as product_image
    FROM inventory_logs l
    LEFT JOIN products p ON l.product_id = p.id
    ORDER BY l.created_at DESC
    LIMIT 100
");
?>

<div class="page-header">
    <div>
        <h1>Activity Logs</h1>
        <p>Recent inventory changes and events</p>
    </div>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Product</th><th>Action</th><th>Change</th><th>Before</th><th>After</th><th>Notes</th><th>Date & Time</th></tr>
            </thead>
            <tbody>
                <?php if($logs->num_rows === 0): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fas fa-history"></i><h3>No activity logged yet</h3></div></td></tr>
                <?php else: ?>
                <?php while($log = $logs->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <?php if($log['product_image']): ?>
                                <img src="uploads/<?= htmlspecialchars($log['product_image']) ?>" style="width:32px;height:32px;object-fit:cover;border-radius:6px;" alt="">
                            <?php else: ?>
                                <div style="width:32px;height:32px;background:var(--bg);border-radius:6px;display:grid;place-items:center;"><i class="fas fa-box" style="color:#94a3b8;font-size:0.8rem;"></i></div>
                            <?php endif; ?>
                            <span style="font-weight:500;font-size:0.85rem;"><?= htmlspecialchars($log['product_name'] ?? 'Deleted Product') ?></span>
                        </div>
                    </td>
                    <td>
                        <?php
                        $actionColors = ['add'=>'badge-active','remove'=>'badge-expired','adjust'=>'badge-near','expired'=>'badge-expired','sold'=>'badge-near'];
                        ?>
                        <span class="badge <?= $actionColors[$log['action']] ?? 'badge-inactive' ?>"><?= ucfirst($log['action']) ?></span>
                    </td>
                    <td style="font-weight:700;color:<?= $log['quantity_change'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                        <?= ($log['quantity_change'] >= 0 ? '+' : '') . $log['quantity_change'] ?>
                    </td>
                    <td><?= $log['quantity_before'] ?></td>
                    <td><?= $log['quantity_after'] ?></td>
                    <td style="font-size:0.82rem;color:#64748b;max-width:200px;"><?= htmlspecialchars($log['notes'] ?? '—') ?></td>
                    <td style="font-size:0.78rem;color:#94a3b8;white-space:nowrap;"><?= date('d M Y H:i', strtotime($log['created_at'])) ?></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
