
<?php
require_once __DIR__ . '/config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('products.php');
}

verifyCsrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    setFlash('Invalid product ID.', 'danger');
    redirect('products.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        setFlash('Product deleted successfully!', 'success');
    } else {
        setFlash('Product not found.', 'danger');
    }

} catch (PDOException $e) {
    setFlash('Unable to delete product. Please try again.', 'danger');
}

redirect('products.php');
