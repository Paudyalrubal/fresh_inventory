<?php
// delete_product.php
session_start();
require_once 'includes/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $conn->prepare("SELECT name, image FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if ($p) {
        // Delete image file
        if ($p['image'] && file_exists(__DIR__ . '/uploads/' . $p['image'])) {
            unlink(__DIR__ . '/uploads/' . $p['image']);
        }
        $del = $conn->prepare("DELETE FROM products WHERE id = ?");
        $del->bind_param("i", $id);
        if ($del->execute()) {
            $_SESSION['success'] = "Product '{$p['name']}' deleted successfully.";
        } else {
            $_SESSION['error'] = 'Failed to delete product.';
        }
    }
}
header('Location: products.php');
exit;
