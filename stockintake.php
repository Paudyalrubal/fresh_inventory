<?php
$pageTitle = 'Stock Intake';
require_once 'includes/header.php';

$errors  = [];
$success = '';

// ── Handle new intake submission ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $product_id    = (int)($_POST['product_id']    ?? 0);
    $quantity      = (int)($_POST['quantity']       ?? 0);
    $supplier      = trim($_POST['supplier']        ?? '');
    $delivery_date = trim($_POST['delivery_date']   ?? '');
    $invoice_no    = trim($_POST['invoice_no']      ?? '');
    $cost_per_unit = (float)($_POST['cost_per_unit']?? 0);
    $notes         = trim($_POST['notes']           ?? '');
    $batch_no      = trim($_POST['batch_no']        ?? '');

    if (!$product_id)    $errors[] = 'Please select a product.';
    if ($quantity <= 0)  $errors[] = 'Quantity must be greater than 0.';
    if (!$delivery_date) $errors[] = 'Delivery date is required.';

    if (empty($errors)) {
        // Insert intake record
        $stmt = $conn->prepare(
            "INSERT INTO stock_intake
             (product_id, quantity, supplier, delivery_date, invoice_no, cost_per_unit, batch_no, notes)
             VALUES (?,?,?,?,?,?,?,?)"
        );
        $stmt->bind_param("iissdss s", $product_id, $quantity, $supplier, $delivery_date, $invoice_no, $cost_per_unit, $batch_no, $notes);
        $stmt->close();

        $stmt = $conn->prepare(
            "INSERT INTO stock_intake
             (product_id, quantity, supplier, delivery_date, invoice_no, cost_per_unit, batch_no, notes)
             VALUES (?,?,?,?,?,?,?,?)"
        );
        $stmt->bind_param("iisssdss",
            $product_id, $quantity, $supplier, $delivery_date,
            $invoice_no, $cost_per_unit, $batch_no, $notes
        );

        if ($stmt->execute()) {
            // Update product stock quantity
            $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?")
                 ->bind_param("ii", $quantity, $product_id);
            $upd = $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
            $upd->bind_param("ii", $quantity, $product_id);
            $upd->execute();

            // Log the action
            $prod = $conn->query("SELECT quantity FROM products WHERE id = $product_id")->fetch_assoc();
            $before = $prod['quantity'] - $quantity;
            $log = $conn->prepare(
                "INSERT INTO inventory_logs (product_id, action, quantity_change, quantity_before, quantity_after, notes)
                 VALUES (?,?,?,?,?,?)"
            );
            $action_type = 'add';
            $log_note    = "Stock intake — Invoice: $invoice_no, Supplier: $supplier";
            $log->bind_param("isiiss", $product_id, $action_type, $quantity, $before, $prod['quantity'], $log_note);
            $log->execute();

            $_SESSION['success'] = "Stock intake recorded successfully! $quantity units added.";
            header('Location: stock_intake.php');
            exit;
        } else {
            $errors[] = 'Database error: ' . $conn->error;
        }
    }
}

// ── Handle delete ─────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Reverse the stock quantity
    $intake = $conn->query("SELECT * FROM stock_intake WHERE id = $del_id")->fetch_assoc();
    if ($intake) {
        $conn->query("UPDATE products SET quantity = GREATEST(0, quantity - {$intake['quantity']}) WHERE id = {$intake['product_id']}");
        $conn->query("DELETE FROM stock_intake WHERE id = $del_id");
        $_SESSION['success'] = 'Intake record deleted and stock reversed.';
    }
    header('Location: stock_intake.php');
    exit;
}

// ── Filters ───────────────────────────────────────────────────────────────
$filterMonth   = $_GET['month']      ?? date('Y-m');
$filterProduct = (int)($_GET['product'] ?? 0);

$where = ["1=1"];
if ($filterMonth)   $where[] = "DATE_FORMAT(si.delivery_date, '%Y-%m') = '$filterMonth'";
if ($filterProduct) $where[] = "si.product_id = $filterProduct";
$whereSQL = implode(' AND ', $where);

// ── Fetch intake records ──────────────────────────────────────────────────
$intakes = $conn->query("
    SELECT si.*, p.name AS product_name, p.sku, c.name AS category_name
    FROM stock_intake si
    JOIN products p ON si.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE $whereSQL
    ORDER BY si.delivery_date DESC, si.created_at DESC
");

// ── Monthly summary ───────────────────────────────────────────────────────
$summary = $conn->query("
    SELECT
        COUNT(*)            AS total_deliveries,
        SUM(si.quantity)    AS total_units,
        SUM(si.quantity * si.cost_per_unit) AS total_cost,
        COUNT(DISTINCT si.product_id) AS unique_products,
        COUNT(DISTINCT si.supplier)   AS unique_suppliers
    FROM stock_intake si
    WHERE $whereSQL
")->fetch_assoc();

// ── Products for dropdown ─────────────────────────────────────────────────
$products   = $conn->query("SELECT id, name, sku FROM products ORDER BY name");
$allProducts = $conn->query("SELECT id, name FROM products ORDER BY name");

// ── Monthly totals for chart ──────────────────────────────────────────────
$monthlyData = $conn->query("
    SELECT DATE_FORMAT(delivery_date,'%b %Y') AS month,
           DATE_FORMAT(delivery_date,'%Y-%m') AS month_key,
           SUM(quantity) AS units,
           COUNT(*) AS deliveries
    FROM stock_intake
    GROUP BY month_key
    ORDER BY month_key DESC
    LIMIT 6
");
$chartLabels = [];
$chartUnits  = [];
while ($row = $monthlyData->fetch_assoc()) {
    array_unshift($chartLabels, $row['month']);
    array_unshift($chartUnits,  (int)$row['units']);
}
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-truck-loading" style="color:var(--primary);margin-right:10px;"></i>Stock Intake</h1>
        <p>Record incoming deliveries and track monthly stock arrivals</p>
    </div>
    <button class="btn btn-primary" onclick="toggleForm()">
        <i class="fas fa-plus"></i> Record Delivery
    </button>
</div>

<!-- ── Summary Cards ─────────────────────────────────────────────────── -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:24px;">
    <div class="card" style="text-align:center;padding:20px 16px;">
        <div style="font-size:1.8rem;font-weight:800;color:var(--primary);"><?= number_format($summary['total_deliveries'] ?? 0) ?></div>
        <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Deliveries</div>
    </div>
    <div class="card" style="text-align:center;padding:20px 16px;">
        <div style="font-size:1.8rem;font-weight:800;color:#6366f1;"><?= number_format($summary['total_units'] ?? 0) ?></div>
        <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Units Received</div>
    </div>
    <div class="card" style="text-align:center;padding:20px 16px;">
        <div style="font-size:1.8rem;font-weight:800;color:#f59e0b;">£<?= number_format($summary['total_cost'] ?? 0, 2) ?></div>
        <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Total Cost</div>
    </div>
    <div class="card" style="text-align:center;padding:20px 16px;">
        <div style="font-size:1.8rem;font-weight:800;color:#10b981;"><?= number_format($summary['unique_products'] ?? 0) ?></div>
        <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Products</div>
    </div>
    <div class="card" style="text-align:center;padding:20px 16px;">
        <div style="font-size:1.8rem;font-weight:800;color:#ec4899;"><?= number_format($summary['unique_suppliers'] ?? 0) ?></div>
        <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:4px;">Suppliers</div>
    </div>
</div>

<!-- ── Add Intake Form (hidden by default) ────────────────────────────── -->
<div id="intakeForm" style="display:none;margin-bottom:24px;">
    <div class="card">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
            <h2><i class="fas fa-plus-circle" style="color:var(--primary);margin-right:8px;"></i>Record New Delivery</h2>
            <button type="button" onclick="toggleForm()" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--text-secondary);">✕</button>
        </div>
        <div class="card-body">
            <?php if ($errors): ?>
            <div class="flash flash-error" style="border-radius:var(--radius);margin-bottom:16px;">
                <ul style="margin:0;padding-left:18px;"><?php foreach($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
            </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Product *</label>
                        <select name="product_id" class="form-control" required>
                            <option value="">Select product...</option>
                            <?php while($p = $products->fetch_assoc()): ?>
                            <option value="<?= $p['id'] ?>" <?= ($_POST['product_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['name']) ?> <?= $p['sku'] ? "({$p['sku']})" : '' ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Delivery Date *</label>
                        <input type="date" name="delivery_date" class="form-control"
                               value="<?= htmlspecialchars($_POST['delivery_date'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Quantity Received *</label>
                        <input type="number" name="quantity" class="form-control" min="1"
                               value="<?= htmlspecialchars($_POST['quantity'] ?? '') ?>" required placeholder="e.g. 50">
                    </div>
                    <div class="form-group">
                        <label>Supplier / Vendor</label>
                        <input type="text" name="supplier" class="form-control"
                               value="<?= htmlspecialchars($_POST['supplier'] ?? '') ?>" placeholder="Supplier name">
                    </div>
                    <div class="form-group">
                        <label>Invoice / Reference No.</label>
                        <input type="text" name="invoice_no" class="form-control"
                               value="<?= htmlspecialchars($_POST['invoice_no'] ?? '') ?>" placeholder="e.g. INV-2024-001">
                    </div>
                    <div class="form-group">
                        <label>Cost Per Unit (£)</label>
                        <input type="number" name="cost_per_unit" class="form-control" step="0.01" min="0"
                               value="<?= htmlspecialchars($_POST['cost_per_unit'] ?? '0.00') ?>">
                    </div>
                    <div class="form-group">
                        <label>Batch / Lot Number</label>
                        <input type="text" name="batch_no" class="form-control"
                               value="<?= htmlspecialchars($_POST['batch_no'] ?? '') ?>" placeholder="e.g. BATCH-2024-A1">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <input type="text" name="notes" class="form-control"
                               value="<?= htmlspecialchars($_POST['notes'] ?? '') ?>" placeholder="Any additional notes...">
                    </div>
                </div>
                <div style="display:flex;gap:10px;margin-top:8px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Delivery</button>
                    <button type="button" onclick="toggleForm()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── Filters ───────────────────────────────────────────────────────── -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            <div class="form-group" style="margin:0;flex:1;min-width:160px;">
                <label style="font-size:0.78rem;">Filter by Month</label>
                <input type="month" name="month" class="form-control" value="<?= htmlspecialchars($filterMonth) ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:200px;">
                <label style="font-size:0.78rem;">Filter by Product</label>
                <select name="product" class="form-control">
                    <option value="">All Products</option>
                    <?php while($p = $allProducts->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>" <?= $filterProduct == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="height:42px;">
                <i class="fas fa-filter"></i> Filter
            </button>
            <a href="stock_intake.php" class="btn btn-secondary" style="height:42px;">
                <i class="fas fa-times"></i> Clear
            </a>
        </form>
    </div>
</div>

<!-- ── Intake Records Table ──────────────────────────────────────────── -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-list" style="color:var(--primary);margin-right:8px;"></i>
            Delivery Records
            <?php if($filterMonth): ?>
            <span style="font-size:0.8rem;font-weight:500;color:var(--text-secondary);margin-left:8px;">
                — <?= date('F Y', strtotime($filterMonth . '-01')) ?>
            </span>
            <?php endif; ?>
        </h2>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if ($intakes->num_rows === 0): ?>
        <div style="text-align:center;padding:60px 20px;color:var(--text-secondary);">
            <i class="fas fa-truck" style="font-size:2.5rem;opacity:.3;display:block;margin-bottom:12px;"></i>
            <p>No delivery records found for this period.</p>
            <button onclick="toggleForm()" class="btn btn-primary" style="margin-top:8px;">
                <i class="fas fa-plus"></i> Record First Delivery
            </button>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:var(--bg);border-bottom:2px solid var(--border);">
                    <th style="padding:12px 16px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Date</th>
                    <th style="padding:12px 16px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Product</th>
                    <th style="padding:12px 16px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Supplier</th>
                    <th style="padding:12px 16px;text-align:center;font-size:0.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Qty</th>
                    <th style="padding:12px 16px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Invoice</th>
                    <th style="padding:12px 16px;text-align:left;font-size:0.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Batch</th>
                    <th style="padding:12px 16px;text-align:right;font-size:0.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Cost</th>
                    <th style="padding:12px 16px;text-align:center;font-size:0.78rem;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row = $intakes->fetch_assoc()):
                $totalCost = $row['quantity'] * $row['cost_per_unit'];
            ?>
                <tr style="border-bottom:1px solid var(--border);transition:.15s;" onmouseover="this.style.background='var(--bg)'" onmouseout="this.style.background=''">
                    <td style="padding:14px 16px;">
                        <div style="font-weight:600;font-size:0.88rem;"><?= date('d M Y', strtotime($row['delivery_date'])) ?></div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);"><?= date('l', strtotime($row['delivery_date'])) ?></div>
                    </td>
                    <td style="padding:14px 16px;">
                        <div style="font-weight:600;font-size:0.88rem;"><?= htmlspecialchars($row['product_name']) ?></div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);"><?= htmlspecialchars($row['category_name'] ?? '') ?></div>
                    </td>
                    <td style="padding:14px 16px;font-size:0.88rem;"><?= htmlspecialchars($row['supplier'] ?: '—') ?></td>
                    <td style="padding:14px 16px;text-align:center;">
                        <span style="background:#dcfce7;color:#166534;padding:4px 12px;border-radius:20px;font-weight:700;font-size:0.85rem;">
                            +<?= number_format($row['quantity']) ?>
                        </span>
                    </td>
                    <td style="padding:14px 16px;font-size:0.85rem;color:var(--text-secondary);"><?= htmlspecialchars($row['invoice_no'] ?: '—') ?></td>
                    <td style="padding:14px 16px;font-size:0.85rem;color:var(--text-secondary);"><?= htmlspecialchars($row['batch_no'] ?: '—') ?></td>
                    <td style="padding:14px 16px;text-align:right;font-weight:600;font-size:0.88rem;">
                        <?= $totalCost > 0 ? '£' . number_format($totalCost, 2) : '—' ?>
                    </td>
                    <td style="padding:14px 16px;text-align:center;">
                        <a href="stock_intake.php?delete=<?= $row['id'] ?>"
                           onclick="return confirm('Delete this record? Stock will be reversed.')"
                           style="color:#ef4444;font-size:0.82rem;text-decoration:none;padding:5px 10px;border:1px solid #fecdd3;border-radius:6px;background:#fff1f2;">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php if($row['notes']): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td colspan="8" style="padding:4px 16px 10px 16px;">
                        <span style="font-size:0.78rem;color:var(--text-secondary);"><i class="fas fa-sticky-note" style="margin-right:4px;"></i><?= htmlspecialchars($row['notes']) ?></span>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── Monthly Chart ──────────────────────────────────────────────────── -->
<?php if (!empty($chartLabels)): ?>
<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h2><i class="fas fa-chart-bar" style="color:var(--primary);margin-right:8px;"></i>Monthly Intake Trend</h2>
    </div>
    <div class="card-body">
        <canvas id="intakeChart" height="80"></canvas>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('intakeChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Units Received',
            data: <?= json_encode($chartUnits) ?>,
            backgroundColor: 'rgba(0,200,150,0.2)',
            borderColor: '#00c896',
            borderWidth: 2,
            borderRadius: 8,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
<?php endif; ?>

<script>
function toggleForm() {
    const f = document.getElementById('intakeForm');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
    if (f.style.display === 'block') f.scrollIntoView({behavior:'smooth', block:'start'});
}
<?php if (!empty($errors)): ?>
// Auto-open form if there were errors
document.addEventListener('DOMContentLoaded', () => document.getElementById('intakeForm').style.display = 'block');
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>