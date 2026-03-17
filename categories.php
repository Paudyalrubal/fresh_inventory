<?php
$pageTitle = 'Categories';
require_once 'includes/header.php';

// Handle add/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = trim($_POST['name'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            if ($name) {
                $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?,?)");
                $stmt->bind_param("ss", $name, $desc);
                $stmt->execute();
                $_SESSION['success'] = "Category '{$name}' added!";
            }
        } elseif ($_POST['action'] === 'delete') {
            $cid = (int)$_POST['category_id'];
            // Set products to null category first
            $conn->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?")->execute() ?: null;
            $upd = $conn->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?");
            $upd->bind_param("i", $cid);
            $upd->execute();
            $del = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $del->bind_param("i", $cid);
            $del->execute();
            $_SESSION['success'] = 'Category deleted.';
        }
        header('Location: categories.php');
        exit;
    }
}

$categories = $conn->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.status != 'inactive'
    GROUP BY c.id
    ORDER BY c.name
");
?>

<div class="page-header">
    <div>
        <h1>Categories</h1>
        <p>Organise your products into categories</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;">

    <!-- Categories Table -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-tags" style="color:var(--primary);margin-right:8px;"></i>All Categories</h2>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>Category Name</th><th>Description</th><th>Products</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if($categories->num_rows === 0): ?>
                    <tr><td colspan="5"><div class="empty-state"><i class="fas fa-tags"></i><h3>No categories yet</h3></div></td></tr>
                    <?php else: ?>
                    <?php while($cat = $categories->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div style="width:38px;height:38px;background:var(--primary-light);border-radius:10px;display:grid;place-items:center;color:var(--primary);font-size:1rem;">
                                    <i class="fas fa-tag"></i>
                                </div>
                                <strong><?= htmlspecialchars($cat['name']) ?></strong>
                            </div>
                        </td>
                        <td style="font-size:0.85rem;color:#64748b;"><?= htmlspecialchars($cat['description'] ?? '—') ?></td>
                        <td>
                            <a href="products.php?cat=<?= $cat['id'] ?>" style="background:var(--primary-light);color:var(--primary-dark);padding:3px 10px;border-radius:20px;font-size:0.8rem;font-weight:700;text-decoration:none;">
                                <?= $cat['product_count'] ?> products
                            </a>
                        </td>
                        <td style="font-size:0.78rem;color:#94a3b8;"><?= date('d M Y', strtotime($cat['created_at'])) ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this category? Products will be uncategorised.')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-icon btn-sm" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Category Form -->
    <div class="card" style="position:sticky;top:calc(var(--topbar-h) + 20px);">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle" style="color:var(--primary);margin-right:8px;"></i>Add Category</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group" style="margin-bottom:16px;">
                    <label>Category Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Dairy Products" required>
                </div>
                <div class="form-group" style="margin-bottom:20px;">
                    <label>Description (optional)</label>
                    <textarea name="description" class="form-control" placeholder="Brief description..." style="min-height:70px;"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                    <i class="fas fa-plus"></i> Add Category
                </button>
            </form>
        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>
