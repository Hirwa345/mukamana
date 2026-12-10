
<?php
require_once __DIR__ . '/config.php';
requireLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = $id !== null && $id !== false && $id > 0;

$product = [
    'product_name' => '',
    'category' => '',
    'description' => '',
    'price' => '',
    'quantity' => '',
    'image' => ''
];

$errors = [];

// Load existing product when editing
if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        setFlash('Product not found.', 'danger');
        redirect('products.php');
    }

    $product = array_merge($product, $existing);
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product['product_name'] = trim($_POST['product_name'] ?? '');
    $product['category'] = trim($_POST['category'] ?? '');
    $product['description'] = trim($_POST['description'] ?? '');
    $product['price'] = trim($_POST['price'] ?? '');
    $product['quantity'] = trim($_POST['quantity'] ?? '');

    // Validate fields
    if ($product['product_name'] === '') {
        $errors[] = 'Product name is required.';
    }

    if ($product['category'] === '') {
        $errors[] = 'Please select a category.';
    }

    if ($product['description'] === '') {
        $errors[] = 'Product description is required.';
    }

    if (!is_numeric($product['price']) || $product['price'] <= 0) {
        $errors[] = 'Enter a valid product price.';
    }

    if (
        filter_var($product['quantity'], FILTER_VALIDATE_INT) === false ||
        $product['quantity'] < 0
    ) {
        $errors[] = 'Enter a valid quantity.';
    }

    // Keep old image if editing
    $imageName = $product['image'];
    $newImageUploaded = false;

    // Check uploaded image
    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must not exceed 2MB.';
        } else {

            $tmpFile = $_FILES['image']['tmp_name'];
            $imageInfo = getimagesize($tmpFile);

            if ($imageInfo === false) {
                $errors[] = 'Please select a valid image.';
            } else {

                $allowedTypes = [
                    IMAGETYPE_JPEG => 'jpg',
                    IMAGETYPE_PNG => 'png',
                    IMAGETYPE_WEBP => 'webp'
                ];

                $imageType = $imageInfo[2];

                if (!isset($allowedTypes[$imageType])) {
                    $errors[] = 'Only JPG, PNG and WEBP images are allowed.';
                } else {
                    $extension = $allowedTypes[$imageType];
                    $imageName = bin2hex(random_bytes(16)) . '.' . $extension;
                    $newImageUploaded = true;
                }
            }
        }
    } elseif (!$isEdit) {
        $errors[] = 'Please select a product image.';
    }

    // Save product
    if (empty($errors)) {

        $uploadDirectory = __DIR__ . '/uploads/';

        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0755, true);
        }

        try {

            // Upload new image
            if ($newImageUploaded) {
                if (!move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    $uploadDirectory . $imageName
                )) {
                    throw new RuntimeException('Unable to save uploaded image.');
                }
            }

            if ($isEdit) {

                $stmt = $pdo->prepare("
                    UPDATE products
                    SET product_name = ?,
                        category = ?,
                        description = ?,
                        price = ?,
                        quantity = ?,
                        image = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $product['product_name'],
                    $product['category'],
                    $product['description'],
                    $product['price'],
                    $product['quantity'],
                    $imageName,
                    $id
                ]);

                // Delete old image after successful update
                if ($newImageUploaded && !empty($product['image'])) {
                    $oldImage = $uploadDirectory . basename($product['image']);

                    if (is_file($oldImage)) {
                        unlink($oldImage);
                    }
                }

                setFlash('Product updated successfully!', 'success');

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO products
                    (product_name, category, description, price, quantity, image)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $product['product_name'],
                    $product['category'],
                    $product['description'],
                    $product['price'],
                    $product['quantity'],
                    $imageName
                ]);

                setFlash('New product added successfully!', 'success');
            }

            redirect('products.php');

        } catch (Throwable $e) {

            // Remove newly uploaded image if saving fails
            if ($newImageUploaded) {
                $savedFile = $uploadDirectory . $imageName;

                if (is_file($savedFile)) {
                    unlink($savedFile);
                }
            }

            $errors[] = 'Unable to save product. Check your database and uploads folder.';
        }
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= $isEdit ? 'Update Product' : 'Add Product' ?> | Online Shop</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    box-sizing: border-box;
}

body {
    background: #f4f6fb;
    font-family: Arial, sans-serif;
    color: #202b3c;
}

.navbar {
    background: linear-gradient(110deg, #1266e8, #6545d9);
    padding: 15px 0;
}

.navbar-brand {
    color: white;
    font-size: 23px;
    font-weight: 800;
}

.navbar a {
    color: white;
    text-decoration: none;
}

.page-container {
    max-width: 1050px;
    margin: 40px auto;
    padding: 0 15px;
}

.page-heading {
    margin-bottom: 25px;
}

.page-heading h2 {
    font-weight: 800;
    font-size: 30px;
}

.page-heading p {
    color: #778196;
}

.form-card {
    background: white;
    border-radius: 18px;
    padding: 35px;
    box-shadow: 0 8px 35px rgba(30, 50, 90, .07);
}

.form-section-title {
    font-size: 19px;
    font-weight: 700;
    margin-bottom: 22px;
}

.form-label {
    font-weight: 600;
    color: #344054;
    margin-bottom: 9px;
}

.form-control, .form-select {
    border: 1px solid #dce2ec;
    border-radius: 10px;
    padding: 13px 14px;
    min-height: 49px;
}

.form-control:focus, .form-select:focus {
    border-color: #3678ed;
    box-shadow: 0 0 0 3px rgba(54,120,237,.12);
}

textarea.form-control {
    min-height: 130px;
}

.image-preview {
    width: 200px;
    height: 180px;
    object-fit: cover;
    border-radius: 12px;
    border: 1px solid #dce2ec;
    margin-top: 15px;
    background: #f4f6fb;
}

.form-footer {
    border-top: 1px solid #edf0f5;
    padding-top: 25px;
    margin-top: 30px;
}

.btn-save {
    background: linear-gradient(110deg, #1266e8, #6545d9);
    color: white;
    border: none;
    border-radius: 10px;
    padding: 13px 25px;
    font-weight: 700;
}

.btn-save:hover {
    color: white;
    transform: translateY(-2px);
}

.btn-cancel {
    background: #edf1f7;
    color: #344054;
    border-radius: 10px;
    padding: 13px 22px;
    font-weight: 600;
    text-decoration: none;
}

.info-card {
    background: linear-gradient(120deg, #eef4ff, #f4f0ff);
    border-radius: 14px;
    padding: 20px;
    margin-top: 22px;
}

.required {
    color: #e54848;
}

@media(max-width:576px) {
    .form-card {
        padding: 22px 17px;
    }

    .page-heading h2 {
        font-size: 24px;
    }

    .form-footer .btn,
    .form-footer a {
        width: 100%;
        text-align: center;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="container d-flex justify-content-between align-items-center">

        <a href="products.php" class="navbar-brand">
            <i class="fas fa-store me-2"></i> ONLINE SHOP
        </a>

        <a href="products.php" class="fw-semibold">
            <i class="fas fa-arrow-left me-2"></i> Back to Products
        </a>

    </div>
</nav>

<div class="page-container">

    <div class="page-heading">
        <h2>
            <i class="fas fa-box-open text-primary me-2"></i>
            <?= $isEdit ? 'Update Product' : 'Add New Product' ?>
        </h2>

        <p>
            <?= $isEdit
                ? 'Edit your product information and update its image.'
                : 'Add a new product and make it available to your customers.' ?>
        </p>
    </div>

    <div class="form-card">

        <div class="form-section-title">
            <i class="fas fa-info-circle text-primary me-2"></i>
            Product Information
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <strong>Please correct the following:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="row g-4">

                <div class="col-md-6">
                    <label class="form-label">
                        Product Name <span class="required">*</span>
                    </label>

                    <input type="text"
                           name="product_name"
                           class="form-control"
                           value="<?= e($product['product_name']) ?>"
                           placeholder="Enter product name"
                           required>
                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Product Category <span class="required">*</span>
                    </label>

                    <?php
                    $categories = [
                        'Electronics',
                        'Fashion',
                        'Clothing',
                        'Shoes',
                        'Accessories',
                        'Home & Living',
                        'Beauty',
                        'Sports',
                        'Other'
                    ];
                    ?>

                    <select name="category" class="form-select" required>
                        <option value="">Choose category</option>

                        <?php foreach ($categories as $category): ?>
                            <option value="<?= e($category) ?>"
                                <?= $product['category'] === $category ? 'selected' : '' ?>>
                                <?= e($category) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-12">

                    <label class="form-label">
                        Product Description <span class="required">*</span>
                    </label>

                    <textarea name="description"
                              class="form-control"
                              placeholder="Describe your product and its benefits..."
                              required><?= e($product['description']) ?></textarea>

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Product Price (RWF) <span class="required">*</span>
                    </label>

                    <input type="number"
                           name="price"
                           class="form-control"
                           min="0.01"
                           step="0.01"
                           value="<?= e($product['price']) ?>"
                           placeholder="Enter price"
                           required>

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Available Quantity <span class="required">*</span>
                    </label>

                    <input type="number"
                           name="quantity"
                           class="form-control"
                           min="0"
                           step="1"
                           value="<?= e($product['quantity']) ?>"
                           placeholder="Enter quantity"
                           required>

                </div>

                <!-- PRODUCT IMAGE UPLOAD -->

                <div class="col-12">

                    <label class="form-label">
                        Product Image <span class="required">*</span>
                    </label>

                    <input
                        type="file"
                        name="image"
                        class="form-control"
                        accept="image/jpeg,image/png,image/webp"
                        <?= $isEdit ? '' : 'required' ?>
                        onchange="previewImage(event)"
                    >

                    <small class="text-secondary">
                        Upload JPG, PNG or WEBP. Maximum size: 2MB.
                        <?= $isEdit ? 'Leave empty to keep the current image.' : '' ?>
                    </small>

                    <div>
                        <?php if (!empty($product['image'])): ?>

                            <p class="mt-3 mb-1 fw-semibold">
                                Current Product Image:
                            </p>

                            <img
                                src="uploads/<?= e(basename($product['image'])) ?>"
                                class="image-preview"
                                id="imagePreview"
                                alt="Current product image"
                            >

                        <?php else: ?>

                            <img
                                id="imagePreview"
                                class="image-preview"
                                src=""
                                alt="Image preview"
                                style="display:none;"
                            >

                        <?php endif; ?>
                    </div>

                </div>

            </div>

            <div class="info-card">

                <i class="fas fa-lightbulb text-primary me-2"></i>

                <strong>Product management tip</strong>

                <p class="mb-0 text-secondary mt-2">
                    Use clear product images, accurate descriptions
                    and correct prices to attract customers.
                </p>

            </div>

            <div class="form-footer d-flex justify-content-between flex-wrap gap-3">

                <a href="products.php" class="btn-cancel">
                    <i class="fas fa-times me-2"></i> Cancel
                </a>

                <button type="submit" class="btn btn-save">

                    <i class="fas <?= $isEdit ? 'fa-save' : 'fa-plus-circle' ?> me-2"></i>

                    <?= $isEdit ? 'Update Product' : 'Save Product' ?>

                </button>

            </div>

        </form>

    </div>

</div>

<script>

function previewImage(event) {

    const file = event.target.files[0];

    const preview = document.getElementById('imagePreview');

    if (file) {

        preview.src = URL.createObjectURL(file);

        preview.style.display = 'block';

    }

}

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
