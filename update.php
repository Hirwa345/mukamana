
<?php
require_once __DIR__ . '/config.php';

requireLogin();

/*
|--------------------------------------------------------------------------
| HANDLE PRODUCT UPDATE
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    $product_name = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $category = trim($_POST['category'] ?? '');

    // Validate product information
    if (
        !$id || $id < 1 ||
        $product_name === '' ||
        $description === '' ||
        $category === '' ||
        !is_numeric($price) ||
        !is_finite((float)$price) ||
        (float)$price < 0 ||
        filter_var($quantity, FILTER_VALIDATE_INT) === false ||
        (int)$quantity < 0
    ) {
        setFlash('Please enter valid product information.', 'danger');

        redirect('update.php?id=' . (int)$id);
    }

    try {

        // Check whether product exists
        $check = $pdo->prepare(
            "SELECT id FROM products WHERE id = ?"
        );

        $check->execute([$id]);

        if (!$check->fetch()) {
            setFlash('Product not found.', 'danger');
            redirect('products.php');
        }

        // Update product in database
        $stmt = $pdo->prepare("
            UPDATE products
            SET product_name = ?,
                description = ?,
                price = ?,
                quantity = ?,
                category = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $product_name,
            $description,
            $price,
            $quantity,
            $category,
            $id
        ]);

        setFlash(
            $stmt->rowCount() > 0
                ? 'Product updated successfully!'
                : 'No changes were made to the product.',
            'success'
        );

        redirect('products.php');

    } catch (PDOException $e) {

        error_log($e->getMessage());

        setFlash('Unable to update product. Please try again.', 'danger');

        redirect('update.php?id=' . $id);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| LOAD PRODUCT FOR EDITING
|--------------------------------------------------------------------------
*/

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    setFlash('Invalid product ID.', 'danger');
    redirect('products.php');
}

try {

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        setFlash('Product not found.', 'danger');
        redirect('products.php');
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlash('Unable to load product.', 'danger');
    redirect('products.php');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Update Product | Online Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .form-container {
            max-width: 750px;
            margin: 50px auto;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .form-title {
            font-weight: bold;
            color: #1e293b;
        }

        .form-control {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .btn {
            padding: 11px 22px;
            border-radius: 8px;
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="form-container">

        <h3 class="form-title mb-2">

            <i class="fas fa-edit text-primary"></i>

            Update Product

        </h3>

        <p class="text-muted mb-4">
            Edit your product information below.
        </p>

        <form action="update.php" method="POST">

            <!-- Product ID -->

            <input type="hidden"
                   name="id"
                   value="<?= (int)$product['id'] ?>">

            <!-- CSRF Token -->

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <!-- Product Name -->

            <label class="form-label">Product Name</label>

            <input type="text"
                   name="product_name"
                   class="form-control"
                   value="<?= htmlspecialchars($product['product_name']) ?>"
                   required>

            <!-- Description -->

            <label class="form-label">Description</label>

            <textarea name="description"
                      class="form-control"
                      rows="4"
                      required><?= htmlspecialchars($product['description']) ?></textarea>

            <!-- Price -->

            <label class="form-label">Price</label>

            <input type="number"
                   name="price"
                   class="form-control"
                   step="0.01"
                   min="0"
                   value="<?= htmlspecialchars((string)$product['price']) ?>"
                   required>

            <!-- Quantity -->

            <label class="form-label">Quantity</label>

            <input type="number"
                   name="quantity"
                   class="form-control"
                   min="0"
                   step="1"
                   value="<?= htmlspecialchars((string)$product['quantity']) ?>"
                   required>

            <!-- Category -->

            <label class="form-label">Category</label>

            <input type="text"
                   name="category"
                   class="form-control"
                   value="<?= htmlspecialchars($product['category']) ?>"
                   required>

            <!-- Buttons -->

            <div class="d-flex gap-2 mt-3">

                <button type="submit"
                        class="btn btn-primary">

                    <i class="fas fa-save"></i>

                    Update Product

                </button>

                <a href="products.php"
                   class="btn btn-secondary">

                    <i class="fas fa-times"></i>

                    Cancel

                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
