<?php
$pageTitle = 'Products';
require_once 'includes/header.php';

$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$category = $_GET['cat'] ?? '';

$where = ["p.status != 'inactive'"];
$params = [];
$types = '';

if ($filter && $filter !== 'all') {
    $where[] = "p.status = ?";
    $params[] = $filter;
    $types .= 's';
}
if ($search) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.supplier LIKE ?)";
    $s = "%$search%";
    $params[] = $s; $params[] = $s; $params[] = $s;
    $types .= 'sss';
}
if ($category) {
    $where[] = "p.category_id = ?";
    $params[] = $category;
    $types .= 'i';
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT p.*, c.name as category_name,
        DATEDIFF(p.expiry_date, CURDATE()) as days_left
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        $whereClause
        ORDER BY p.expiry_date ASC, p.created_at DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
?>

<div class="page-header">
    <div>
        <h1>Products</h1>
        <p>Manage all your inventory items</p>
    </div>
    <a href="add_product.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Product</a>
</div>

<!-- Filters -->
<div class="filters-row">
    <a href="products.php" class="filter-badge <?= $filter==='all'?'active':'' ?>" data-filter="all">All Products</a>
    <a href="products.php?filter=active" class="filter-badge <?= $filter==='active'?'active':'' ?>">Active</a>
    <a href="products.php?filter=near_expiry" class="filter-badge near-filter <?= $filter==='near_expiry'?'active':'' ?>">Near Expiry</a>
    <a href="products.php?filter=expired" class="filter-badge expired-filter <?= $filter==='expired'?'active':'' ?>">Expired</a>

    <form method="GET" style="display:flex;gap:8px;margin-left:auto;flex-wrap:wrap;">
        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
        <select name="cat" class="form-control" style="width:auto;padding:7px 12px;font-size:0.85rem;" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php while($cat = $categories->fetch_assoc()): ?>
            <option value="<?= $cat['id'] ?>" <?= $category==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
            <?php endwhile; ?>
        </select>
        <div style="display:flex;align-items:center;background:#fff;border:1.5px solid #e2e8f0;border-radius:10px;padding:0 12px;gap:8px;">
            <i class="fas fa-search" style="color:#94a3b8;font-size:0.82rem;"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search..." style="border:none;outline:none;font-family:var(--font-body);font-size:0.88rem;padding:8px 0;min-width:140px;">
        </div>
        <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-filter"></i> Filter</button>
        <?php if($search || $category || $filter !== 'all'): ?>
        <a href="products.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Category</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Mfg Date</th>
                    <th>Expiry Date</th>
                    <th>Days Left</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($products->num_rows === 0): ?>
                <tr><td colspan="10">
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>No products found</h3>
                        <p>Try adjusting your search or filters</p>
                    </div>
                </td></tr>
                <?php else: ?>
                <?php while($p = $products->fetch_assoc()): ?>
                <tr data-status="<?= $p['status'] ?>">
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if($p['image']): ?>
                                <img src="uploads/<?= htmlspecialchars($p['image']) ?>" class="product-img" alt="">
                            <?php else: ?>
                                <div class="product-img-placeholder"><i class="fas fa-box"></i></div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:600;"><?= htmlspecialchars($p['name']) ?></div>
                                <?php if($p['supplier']): ?>
                                <div style="font-size:0.72rem;color:#94a3b8;"><?= htmlspecialchars($p['supplier']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td style="font-size:0.8rem;color:#64748b;"><?= htmlspecialchars($p['sku'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($p['category_name'] ?? '—') ?></td>
                    <td><strong><?= $p['quantity'] ?></strong> <span style="color:#94a3b8;font-size:0.8rem;"><?= $p['unit'] ?></span></td>
                    <td>£<?= number_format($p['price'], 2) ?></td>
                    <td style="font-size:0.82rem;"><?= $p['manufacture_date'] ? date('d M Y', strtotime($p['manufacture_date'])) : '—' ?></td>
                    <td style="font-size:0.82rem;font-weight:500;"><?= $p['expiry_date'] ? date('d M Y', strtotime($p['expiry_date'])) : '—' ?></td>
                    <td>
                        <?php if($p['expiry_date']): ?>
                            <?php if($p['days_left'] < 0): ?>
                                <span style="color:var(--danger);font-weight:700;font-size:0.82rem;">Expired</span>
                            <?php elseif($p['days_left'] == 0): ?>
                                <span style="color:var(--danger);font-weight:700;font-size:0.82rem;">Today!</span>
                            <?php elseif($p['days_left'] <= 7): ?>
                                <span style="color:#a16207;font-weight:700;font-size:0.82rem;"><?= $p['days_left'] ?>d</span>
                            <?php else: ?>
                                <span style="color:#64748b;font-size:0.82rem;"><?= $p['days_left'] ?> days</span>
                            <?php endif; ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td>
                        <?php
                        $badges = ['active'=>'badge-active','expired'=>'badge-expired','near_expiry'=>'badge-near','inactive'=>'badge-inactive'];
                        $labels = ['active'=>'Active','expired'=>'Expired','near_expiry'=>'Near Expiry','inactive'=>'Inactive'];
                        ?>
                        <span class="badge <?= $badges[$p['status']] ?? '' ?>"><?= $labels[$p['status']] ?? $p['status'] ?></span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="view_product.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-icon btn-sm" title="View"><i class="fas fa-eye"></i></a>
                            <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-icon btn-sm" title="Edit"><i class="fas fa-pencil"></i></a>
                            <a href="delete_product.php?id=<?= $p['id'] ?>" class="btn btn-danger btn-icon btn-sm btn-delete-confirm" title="Delete"><i class="fas fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<button class="scroll-top"><i class="fas fa-arrow-up"></i></button>

<?php require_once 'includes/footer.php'; ?>
