<?php
$pageTitle = 'Edit Product';
require_once 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: products.php'); exit; }

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
if (!$p) { $_SESSION['error'] = 'Product not found.'; header('Location: products.php'); exit; }

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name             = trim($_POST['name']             ?? '');
    $sku              = trim($_POST['sku']              ?? '');
    $category_id      = (int)($_POST['category_id']    ?? 0);
    $description      = trim($_POST['description']     ?? '');
    $quantity         = (int)($_POST['quantity']        ?? 0);
    $unit             = trim($_POST['unit']             ?? 'pcs');
    $price            = (float)($_POST['price']         ?? 0);
    $cost_price       = (float)($_POST['cost_price']    ?? 0);
    $manufacture_date = trim($_POST['manufacture_date'] ?? '') ?: null;
    $expiry_date      = trim($_POST['expiry_date']      ?? '') ?: null;
    $alert_days       = (int)($_POST['alert_days']      ?? 7);
    $supplier         = trim($_POST['supplier']         ?? '');
    $barcode          = trim($_POST['barcode']          ?? '');

    if (!$name) $errors[] = 'Product name is required.';

    // Handle new image upload
    $newImage = handleImageUpload($errors);
    if ($newImage) {
        // Delete old image file if it exists
        $oldPath = dirname(__DIR__) . '/uploads/' . $p['image'];
        if ($p['image'] && file_exists($oldPath)) @unlink($oldPath);
        $imageName = $newImage;
    } else {
        $imageName = $p['image']; // keep existing
    }

    if (empty($errors)) {
        $today  = date('Y-m-d');
        $status = 'active';
        if ($expiry_date && $expiry_date < $today)
            $status = 'expired';
        elseif ($expiry_date && strtotime($expiry_date) <= strtotime("+{$alert_days} days"))
            $status = 'near_expiry';

        // Same 15 params as add, plus id at end = 16
        $stmt = $conn->prepare(
            "UPDATE products SET
             name=?,category_id=?,sku=?,description=?,image=?,
             quantity=?,unit=?,price=?,cost_price=?,
             manufacture_date=?,expiry_date=?,alert_days=?,
             supplier=?,barcode=?,status=?
             WHERE id=?"
        );
        $stmt->bind_param("sisssisddssisssi",
            $name, $category_id, $sku, $description, $imageName,
            $quantity, $unit, $price, $cost_price,
            $manufacture_date, $expiry_date, $alert_days,
            $supplier, $barcode, $status,
            $id
        );

        if ($stmt->execute()) {
            $_SESSION['success'] = "Product '{$name}' updated successfully!";
            header("Location: view_product.php?id=$id");
            exit;
        } else {
            $errors[] = 'Database error: ' . $conn->error;
        }
    }

    $p = array_merge($p, $_POST, ['image' => $imageName]);
}
?>

<div class="page-header">
    <div>
        <h1>Edit Product</h1>
        <p>Updating: <strong><?= htmlspecialchars($p['name']) ?></strong></p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="view_product.php?id=<?= $id ?>" class="btn btn-secondary"><i class="fas fa-eye"></i> View</a>
        <a href="products.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="flash flash-error" style="border-radius:var(--radius);margin-bottom:20px;">
    <div>
        <strong><i class="fas fa-exclamation-circle"></i> Errors:</strong>
        <ul style="margin-top:4px;padding-left:18px;"><?php foreach($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
    </div>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start;">

    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card">
            <div class="card-header"><h2><i class="fas fa-info-circle" style="color:var(--primary);margin-right:8px;"></i>Basic Information</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group form-full">
                        <label>Product Name *</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($p['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>SKU</label>
                        <input type="text" name="sku" class="form-control" value="<?= htmlspecialchars($p['sku'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php while($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= $cat['id'] ?>" <?= $p['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Supplier</label>
                        <input type="text" name="supplier" class="form-control" value="<?= htmlspecialchars($p['supplier'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Barcode</label>
                        <input type="text" name="barcode" class="form-control" value="<?= htmlspecialchars($p['barcode'] ?? '') ?>">
                    </div>
                    <div class="form-group form-full">
                        <label>Description</label>
                        <textarea name="description" class="form-control"><?= htmlspecialchars($p['description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><i class="fas fa-tags" style="color:var(--primary);margin-right:8px;"></i>Stock & Pricing</h2></div>
            <div class="card-body">
                <div class="form-grid cols-3">
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" class="form-control" min="0" value="<?= $p['quantity'] ?>">
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <select name="unit" class="form-control">
                            <?php foreach(['pcs','kg','g','mg','L','ml','bottles','cans','boxes','packs','bags','cartons','loaves','bunches','cups'] as $u): ?>
                            <option value="<?= $u ?>" <?= $p['unit'] === $u ? 'selected' : '' ?>><?= $u ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Retail Price (£)</label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0" value="<?= $p['price'] ?>">
                    </div>
                    <div class="form-group">
                        <label>Cost Price (£)</label>
                        <input type="number" name="cost_price" class="form-control" step="0.01" min="0" value="<?= $p['cost_price'] ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><i class="fas fa-calendar-alt" style="color:var(--primary);margin-right:8px;"></i>Dates & Expiry</h2></div>
            <div class="card-body">
                <div class="form-grid cols-3">
                    <div class="form-group">
                        <label>Manufacture Date</label>
                        <input type="date" name="manufacture_date" class="form-control" value="<?= htmlspecialchars($p['manufacture_date'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="<?= htmlspecialchars($p['expiry_date'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Alert Days</label>
                        <input type="number" name="alert_days" class="form-control" min="1" value="<?= $p['alert_days'] ?? 7 ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div style="display:flex;flex-direction:column;gap:20px;position:sticky;top:calc(var(--topbar-h) + 20px);">
        <div class="card">
            <div class="card-header"><h2><i class="fas fa-image" style="color:var(--primary);margin-right:8px;"></i>Product Image</h2></div>
            <div class="card-body">
                <!-- Current/preview image -->
                <div id="previewBox" style="<?= $p['image'] ? '' : 'display:none;' ?>margin-bottom:12px;">
                    <img id="imgPreview"
                         src="<?= $p['image'] ? 'uploads/'.htmlspecialchars($p['image']) : '' ?>"
                         alt="Preview"
                         style="width:100%;height:180px;object-fit:cover;border-radius:10px;border:1px solid var(--border);">
                    <button type="button" onclick="clearImage()"
                            style="margin-top:8px;width:100%;padding:7px;border:1.5px solid #fecdd3;background:#fff1f2;color:#991b1b;border-radius:8px;cursor:pointer;font-size:0.82rem;">
                        <i class="fas fa-times"></i> Remove / change image
                    </button>
                </div>

                <div id="dropZone"
                     style="<?= $p['image'] ? 'display:none;' : '' ?>border:2px dashed var(--border);border-radius:12px;padding:24px 16px;text-align:center;cursor:pointer;background:var(--bg);"
                     onclick="document.getElementById('imageInput').click()"
                     ondragover="event.preventDefault();this.style.borderColor='var(--primary)'"
                     ondragleave="this.style.borderColor='var(--border)'"
                     ondrop="handleDrop(event)">
                    <i class="fas fa-cloud-upload-alt" style="font-size:2rem;color:var(--primary);display:block;margin-bottom:8px;"></i>
                    <p style="font-size:0.85rem;color:var(--text-secondary);margin:0;">Click or drag &amp; drop new image</p>
                    <span style="font-size:0.75rem;color:var(--text-muted);">JPG, PNG, WEBP — max 5 MB</span>
                </div>

                <input type="file" name="image" id="imageInput"
                       accept="image/jpeg,image/png,image/gif,image/webp"
                       style="display:none;" onchange="previewImage(this)">
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
                    <i class="fas fa-save"></i> Save Changes
                </button>
                <a href="view_product.php?id=<?= $id ?>" class="btn btn-secondary" style="width:100%;justify-content:center;margin-top:10px;">
                    Cancel
                </a>
            </div>
        </div>
    </div>

</div>
</form>

<script>
function previewImage(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('imgPreview').src = e.target.result;
        document.getElementById('previewBox').style.display = 'block';
        document.getElementById('dropZone').style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
}
function clearImage() {
    document.getElementById('imageInput').value = '';
    document.getElementById('imgPreview').src = '';
    document.getElementById('previewBox').style.display = 'none';
    document.getElementById('dropZone').style.display = 'block';
}
function handleDrop(e) {
    e.preventDefault();
    document.getElementById('dropZone').style.borderColor = 'var(--border)';
    const file = e.dataTransfer.files[0];
    if (!file) return;
    const dt = new DataTransfer();
    dt.items.add(file);
    const input = document.getElementById('imageInput');
    input.files = dt.files;
    previewImage(input);
}
</script>

<?php require_once 'includes/footer.php'; ?>
