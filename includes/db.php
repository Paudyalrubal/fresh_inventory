<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fresh_inventory');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<!DOCTYPE html><html><head>
    <style>body{font-family:sans-serif;display:grid;place-items:center;min-height:100vh;background:#f0f4f8;}
    .b{background:#fff;padding:40px;border-radius:16px;border:2px solid #fecdd3;text-align:center;max-width:500px;}
    h2{color:#991b1b;}p{color:#64748b;}code{background:#f1f5f9;padding:4px 8px;border-radius:6px;}</style>
    </head><body><div class="b">
    <h2>⚠️ Database Connection Failed</h2>
    <p>Check <code>includes/db.php</code></p>
    <p><strong>Error:</strong> ' . htmlspecialchars($conn->connect_error) . '</p>
    </div></body></html>');
}

$conn->set_charset("utf8mb4");

$conn->query("UPDATE products SET status='expired'     WHERE expiry_date < CURDATE() AND status != 'inactive'");
$conn->query("UPDATE products SET status='near_expiry' WHERE expiry_date >= CURDATE() AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL alert_days DAY) AND status NOT IN ('expired','inactive')");
$conn->query("UPDATE products SET status='active'      WHERE expiry_date > DATE_ADD(CURDATE(), INTERVAL alert_days DAY) AND status NOT IN ('inactive')");

function isLoggedIn()  { return isset($_SESSION['user_id']); }
function requireLogin(){ if (!isLoggedIn()) { header('Location: login.php'); exit; } }

function handleImageUpload(array &$errors): ?string
{
    if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $map = [
            UPLOAD_ERR_INI_SIZE   => 'Image exceeds server limit.',
            UPLOAD_ERR_FORM_SIZE  => 'Image exceeds form size limit.',
            UPLOAD_ERR_PARTIAL    => 'Image only partially uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temp folder missing.',
            UPLOAD_ERR_CANT_WRITE => 'Server cannot write to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension blocked the upload.',
        ];
        $errors[] = $map[$_FILES['image']['error']] ?? 'Upload error code ' . $_FILES['image']['error'];
        return null;
    }

    $tmpPath = $_FILES['image']['tmp_name'];
    $origExt = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

    $allowedExts  = ['jpg','jpeg','png','gif','webp'];
    $allowedMimes = ['image/jpeg','image/png','image/gif','image/webp'];
    $realMime     = (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);

    if (!in_array($origExt, $allowedExts) || !in_array($realMime, $allowedMimes)) {
        $errors[] = 'Invalid image type. Please use JPG, PNG, GIF or WEBP.';
        return null;
    }
    if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
        $errors[] = 'Image too large. Maximum size is 5 MB.';
        return null;
    }

    // Use DOCUMENT_ROOT — most reliable on Mac XAMPP
    $docRoot   = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
    $uploadDir = $docRoot . '/fresh_inventory/uploads/';

    if (!file_exists($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }
    @chmod($uploadDir, 0777);

    if (!is_writable($uploadDir)) {
        $errors[] = 'Uploads folder not writable. Run in Terminal: <code>chmod -R 777 ' . $uploadDir . '</code>';
        return null;
    }

    $filename = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $origExt;

    if (!move_uploaded_file($tmpPath, $uploadDir . $filename)) {
        $errors[] = 'Failed to save image. Please try again.';
        return null;
    }

    return $filename;
}