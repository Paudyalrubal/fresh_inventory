<?php
$pageTitle = 'Add Product';
require_once 'includes/header.php';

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

    if (!$name)        $errors[] = 'Product name is required.';
    if (!$expiry_date) $errors[] = 'Expiry date is required.';
    if ($expiry_date && $manufacture_date && strtotime($expiry_date) < strtotime($manufacture_date))
        $errors[] = 'Expiry date cannot be before manufacture date.';

    $imageName = handleImageUpload($errors);

    if (empty($errors)) {

        $today  = date('Y-m-d');
        $status = 'active';
        if ($expiry_date < $today)
            $status = 'expired';
        elseif (strtotime($expiry_date) <= strtotime("+{$alert_days} days"))
            $status = 'near_expiry';

        // 15 placeholders, 15 variables
        // Positions: name(s) cat(i) sku(s) desc(s) img(s) qty(i) unit(s) price(d) cost(d) mfg(s) exp(s) alert(i) supplier(s) barcode(s) status(s)
        $stmt = $conn->prepare(
            "INSERT INTO products
             (name,category_id,sku,description,image,quantity,unit,price,cost_price,manufacture_date,expiry_date,alert_days,supplier,barcode,status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->bind_param("sisssisddssisss",
            $name,
            $category_id,
            $sku,
            $description,
            $imageName,
            $quantity,
            $unit,
            $price,
            $cost_price,
            $manufacture_date,
            $expiry_date,
            $alert_days,
            $supplier,
            $barcode,
            $status
        );

        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            $log   = $conn->prepare(
                "INSERT INTO inventory_logs (product_id,action,quantity_change,quantity_before,quantity_after,notes)
                 VALUES (?,?,?,0,?,?)"
            );
            $logAction = 'add';
            $logNote   = 'Product added to inventory';
            $log->bind_param("isiss", $newId, $logAction, $quantity, $quantity, $logNote);
            $log->execute();

            $_SESSION['success'] = "Product '{$name}' added successfully!";
            header('Location: products.php');
            exit;
        } else {
            $errors[] = 'Database error: ' . $conn->error;
        }
    }
}
?>

<div class="page-header">
    <div>
        <h1>Add New Product</h1>
        <p>Enter product details below</p>
    </div>
    <a href="products.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if ($errors): ?>
<div class="flash flash-error" style="border-radius:var(--radius);margin-bottom:20px;">
    <div>
        <strong><i class="fas fa-exclamation-circle"></i> Please fix the following:</strong>
        <ul style="margin-top:6px;padding-left:20px;">
            <?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start;">

    <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- Basic Info -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-info-circle" style="color:var(--primary);margin-right:8px;"></i>Basic Information</h2>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group form-full">
                        <label>Product Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Full Cream Milk 1L"
                               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>SKU / Product Code</label>
                        <input type="text" name="sku" class="form-control" placeholder="e.g. DAI001"
                               value="<?= htmlspecialchars($_POST['sku'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($_POST['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Supplier / Brand</label>
                        <input type="text" name="supplier" class="form-control" placeholder="Supplier name"
                               value="<?= htmlspecialchars($_POST['supplier'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Barcode (optional)</label>
                        <input type="text" name="barcode" class="form-control" placeholder="Barcode number"
                               value="<?= htmlspecialchars($_POST['barcode'] ?? '') ?>">
                    </div>
                    <div class="form-group form-full">
                        <label>Description</label>
                        <textarea name="description" class="form-control" placeholder="Optional product description..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stock & Pricing -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-tags" style="color:var(--primary);margin-right:8px;"></i>Stock & Pricing</h2>
            </div>
            <div class="card-body">
                <div class="form-grid cols-3">
                    <div class="form-group">
                        <label>Quantity *</label>
                        <input type="number" name="quantity" class="form-control" min="0"
                               value="<?= htmlspecialchars($_POST['quantity'] ?? '0') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <select name="unit" class="form-control">
                            <?php foreach (['pcs','kg','g','mg','L','ml','bottles','cans','boxes','packs','bags','cartons','loaves','bunches','cups'] as $u): ?>
                            <option value="<?= $u ?>" <?= ($_POST['unit'] ?? 'pcs') === $u ? 'selected' : '' ?>><?= $u ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Retail Price (£)</label>
                        <input type="number" name="price" class="form-control" min="0" step="0.01"
                               value="<?= htmlspecialchars($_POST['price'] ?? '0.00') ?>">
                    </div>
                    <div class="form-group">
                        <label>Cost Price (£)</label>
                        <input type="number" name="cost_price" class="form-control" min="0" step="0.01"
                               value="<?= htmlspecialchars($_POST['cost_price'] ?? '0.00') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Dates -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-calendar-alt" style="color:var(--primary);margin-right:8px;"></i>Dates & Expiry Tracking</h2>
            </div>
            <div class="card-body">
                <div class="form-grid cols-3">
                    <div class="form-group">
                        <label>Manufacture Date</label>
                        <input type="date" name="manufacture_date" class="form-control"
                               value="<?= htmlspecialchars($_POST['manufacture_date'] ?? date('Y-m-d')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Expiry Date *</label>
                        <input type="date" name="expiry_date" class="form-control"
                               value="<?= htmlspecialchars($_POST['expiry_date'] ?? '') ?>" required>
                        <span class="form-hint">Required for expiry tracking</span>
                    </div>
                    <div class="form-group">
                        <label>Alert Days Before Expiry</label>
                        <input type="number" name="alert_days" class="form-control" min="1" max="365"
                               value="<?= htmlspecialchars($_POST['alert_days'] ?? '7') ?>">
                        <span class="form-hint">Warn X days before expiry</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Image Sidebar -->
    <div style="display:flex;flex-direction:column;gap:20px;position:sticky;top:calc(var(--topbar-h) + 20px);">
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-image" style="color:var(--primary);margin-right:8px;"></i>Product Image</h2>
            </div>
            <div class="card-body">
                <!-- Preview box -->
                <div id="previewBox" style="display:none;margin-bottom:12px;">
                    <img id="imgPreview" src="" alt="Preview"
                         style="width:100%;height:200px;object-fit:cover;border-radius:10px;border:1px solid var(--border);">
                    <button type="button" onclick="clearImage()"
                            style="margin-top:8px;width:100%;padding:7px;border:1.5px solid #fecdd3;background:#fff1f2;color:#991b1b;border-radius:8px;cursor:pointer;font-size:0.82rem;">
                        <i class="fas fa-times"></i> Remove image
                    </button>
                </div>

                <!-- Drop zone -->
                <div id="dropZone"
                     style="border:2px dashed var(--border);border-radius:12px;padding:32px 16px;text-align:center;cursor:pointer;background:var(--bg);transition:.2s;"
                     onclick="document.getElementById('imageInput').click()"
                     ondragover="event.preventDefault();this.style.borderColor='var(--primary)'"
                     ondragleave="this.style.borderColor='var(--border)'"
                     ondrop="handleDrop(event)">
                    <i class="fas fa-cloud-upload-alt" style="font-size:2.2rem;color:var(--primary);display:block;margin-bottom:10px;"></i>
                    <p style="font-size:0.88rem;color:var(--text-secondary);margin:0;">Click or drag &amp; drop image here</p>
                    <span style="font-size:0.75rem;color:var(--text-muted);">JPG, PNG, WEBP — max 5 MB</span>
                </div>

                <input type="file" name="image" id="imageInput"
                       accept="image/jpeg,image/png,image/gif,image/webp"
                       style="display:none;"
                       onchange="previewImage(this)">
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
                    <i class="fas fa-plus-circle"></i> Add Product
                </button>
                <a href="products.php" class="btn btn-secondary" style="width:100%;justify-content:center;margin-top:10px;">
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
    // Transfer to file input
    const dt = new DataTransfer();
    dt.items.add(file);
    const input = document.getElementById('imageInput');
    input.files = dt.files;
    previewImage(input);
}
</script>

<?php require_once 'includes/footer.php'; ?>
