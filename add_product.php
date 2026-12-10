
<?php
require_once __DIR__ . '/config.php';
requireLogin();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_name = trim($_POST['product_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $price        = trim($_POST['price'] ?? '');
    $quantity     = trim($_POST['quantity'] ?? '');
    $category     = trim($_POST['category'] ?? '');

    if (
        $product_name === '' ||
        $description === '' ||
        $price === '' ||
        $quantity === '' ||
        $category === ''
    ) {
        $message = 'Please fill in all required fields.';
        $messageType = 'danger';

    } elseif (!is_numeric($price) || (float)$price <= 0) {
        $message = 'Please enter a valid price.';
        $messageType = 'danger';

    } elseif (
        filter_var($quantity, FILTER_VALIDATE_INT) === false ||
        (int)$quantity < 0
    ) {
        $message = 'Please enter a valid quantity.';
        $messageType = 'danger';

    } else {
        try {
            $sql = "INSERT INTO products
                    (product_name, description, price, quantity, category)
                    VALUES (?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $product_name,
                $description,
                $price,
                $quantity,
                $category
            ]);

            $message = 'Product added successfully!';
            $messageType = 'success';

        } catch (PDOException $e) {
            $message = 'Unable to save product. Please check your database.';
            $messageType = 'danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add New Product | Online Product Management</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f1f5fb;
    font-family: 'Segoe UI', Arial, sans-serif;
    color: #172554;
}

/* TOP NAVBAR */
.topbar {
    height: 75px;
    background: linear-gradient(110deg, #0866e8, #123778);
    color: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 25px;
    position: sticky;
    top: 0;
    z-index: 1000;
}

.brand {
    font-size: 23px;
    font-weight: 800;
}

.brand i {
    margin-right: 12px;
}

.topbar a {
    color: white;
    text-decoration: none;
}

/* SIDEBAR */
.sidebar {
    position: fixed;
    top: 75px;
    bottom: 0;
    left: 0;
    width: 245px;
    background: linear-gradient(180deg, #102b50, #071c38);
    padding: 25px 15px;
    color: white;
}

.sidebar a {
    display: block;
    padding: 15px;
    margin-bottom: 8px;
    color: #e5efff;
    text-decoration: none;
    border-radius: 10px;
    font-weight: 600;
    transition: 0.3s;
}

.sidebar a i {
    width: 28px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #0875f9;
    color: white;
}

.sidebar-promo {
    margin-top: 35px;
    background: linear-gradient(135deg, #0754b5, #087bfa);
    padding: 25px 15px;
    border-radius: 15px;
    text-align: center;
}

.sidebar-promo i {
    font-size: 38px;
    margin-bottom: 15px;
}

/* MAIN CONTENT */
.main-content {
    margin-left: 245px;
    padding: 35px 30px;
}

.product-card {
    background: white;
    border-radius: 18px;
    padding: 30px;
    box-shadow: 0 5px 25px rgba(20, 50, 100, 0.10);
    border: 1px solid #e1e9f5;
}

.page-heading {
    display: flex;
    align-items: center;
    gap: 18px;
    border-bottom: 2px solid #0875f9;
    padding-bottom: 22px;
    margin-bottom: 25px;
}

.heading-icon {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #1685ff, #0754d6);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
}

.page-heading h2 {
    font-size: 29px;
    font-weight: 800;
    margin: 0;
}

.page-heading p {
    color: #64748b;
    margin: 5px 0 0;
}

.form-label {
    font-weight: 700;
    color: #172554;
    margin-bottom: 9px;
}

.form-control,
.form-select {
    min-height: 49px;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    padding: 12px 15px;
    font-size: 15px;
}

textarea.form-control {
    min-height: 125px;
    resize: vertical;
}

.form-control:focus,
.form-select:focus {
    border-color: #0875f9;
    box-shadow: 0 0 0 3px rgba(8,117,249,.12);
}

.input-group-text {
    background: #eff6ff;
    color: #0866e8;
    border-color: #cbd5e1;
}

.btn-save {
    background: linear-gradient(100deg, #0875f9, #0754d6);
    color: white;
    padding: 14px 35px;
    border-radius: 10px;
    font-weight: 700;
    border: none;
}

.btn-save:hover {
    background: #0647b7;
    color: white;
    transform: translateY(-2px);
}

.btn-reset {
    background: #e8edf7;
    color: #172554;
    padding: 14px 35px;
    border-radius: 10px;
    font-weight: 700;
    border: none;
}

.btn-reset:hover {
    background: #d5deed;
}

.required {
    color: red;
}

.promo-area {
    text-align: center;
    padding: 25px 10px;
}

.promo-area i {
    font-size: 125px;
    color: #0875f9;
    margin-bottom: 20px;
}

.promo-area h3 {
    font-weight: 800;
    font-style: italic;
}

.promo-area span {
    color: #0875f9;
}

@media(max-width: 850px) {
    .sidebar {
        display: none;
    }

    .main-content {
        margin-left: 0;
        padding: 20px 12px;
    }

    .product-card {
        padding: 20px;
    }

    .page-heading h2 {
        font-size: 23px;
    }

    .promo-area {
        display: none;
    }
}

@media(max-width: 500px) {
    .brand {
        font-size: 16px;
    }

    .topbar {
        padding: 0 12px;
    }

    .page-heading {
        gap: 10px;
    }

    .heading-icon {
        width: 52px;
        height: 52px;
        font-size: 22px;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="topbar">
    <div class="brand">
        <i class="fas fa-cart-shopping"></i>
        Online Product Management
    </div>

    <a href="logout.php" class="btn btn-outline-light">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</nav>

<!-- SIDEBAR -->
<aside class="sidebar">

    <a href="home.php">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="index.php">
        <i class="fas fa-box"></i> Products
    </a>

    <a href="add_product.php" class="active">
        <i class="fas fa-plus-circle"></i> Add Product
    </a>

    <a href="categories.php">
        <i class="fas fa-tags"></i> Categories
    </a>

    <a href="reports.php">
        <i class="fas fa-chart-bar"></i> Reports
    </a>

    <hr>

    <a href="logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

    <div class="sidebar-promo">
        <i class="fas fa-rocket"></i>
        <h5>Grow Your Business</h5>
        <p class="mb-0">With Our Platform!</p>
    </div>

</aside>

<!-- MAIN CONTENT -->
<main class="main-content">

<div class="product-card">

    <div class="page-heading">

        <div class="heading-icon">
            <i class="fas fa-cube"></i>
        </div>

        <div>
            <h2>Add New Product</h2>
            <p>Fill in the details below to add a new product to your store.</p>
        </div>

    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">

        <!-- PROMOTIONAL SECTION -->
        <div class="col-lg-3 promo-area">

            <i class="fas fa-cart-shopping"></i>

            <h3>
                Add Great Products
                <br>
                <span>Grow More Sales!</span>
            </h3>

            <p class="text-secondary">
                Manage your store and keep your products organized.
            </p>

        </div>

        <!-- PRODUCT FORM -->
        <div class="col-lg-9">

            <form method="POST" action="">

                <div class="mb-4">
                    <label class="form-label">
                        <i class="fas fa-cube me-2"></i>
                        Product Name <span class="required">*</span>
                    </label>

                    <input type="text"
                           name="product_name"
                           class="form-control"
                           placeholder="Enter product name..."
                           value="<?php echo htmlspecialchars($_POST['product_name'] ?? ''); ?>"
                           maxlength="150"
                           required>
                </div>

                <div class="mb-4">
                    <label class="form-label">
                        <i class="fas fa-align-left me-2"></i>
                        Description <span class="required">*</span>
                    </label>

                    <textarea name="description"
                              class="form-control"
                              placeholder="Enter product description..."
                              required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>

                <div class="row">

                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            <i class="fas fa-dollar-sign me-2"></i>
                            Price <span class="required">*</span>
                        </label>

                        <input type="number"
                               name="price"
                               class="form-control"
                               placeholder="Enter price (e.g. 99.99)"
                               min="0.01"
                               step="0.01"
                               value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            <i class="fas fa-boxes-stacked me-2"></i>
                            Quantity <span class="required">*</span>
                        </label>

                        <input type="number"
                               name="quantity"
                               class="form-control"
                               placeholder="Enter quantity (e.g. 100)"
                               min="0"
                               step="1"
                               value="<?php echo htmlspecialchars($_POST['quantity'] ?? ''); ?>"
                               required>
                    </div>

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        <i class="fas fa-th-large me-2"></i>
                        Category <span class="required">*</span>
                    </label>

                    <select name="category" class="form-select" required>

                        <option value="">Select Category</option>

                        <?php
                        $categories = [
                            'Electronics',
                            'Clothing',
                            'Food',
                            'Furniture',
                            'Books',
                            'Sports',
                            'Beauty',
                            'Other'
                        ];

                        foreach ($categories as $cat):
                        ?>

                            <option value="<?php echo htmlspecialchars($cat); ?>"
                                <?php echo (($_POST['category'] ?? '') === $cat) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="d-flex flex-wrap gap-3">

                    <button type="submit" class="btn-save">
                        <i class="fas fa-plus me-2"></i>
                        Save Product
                    </button>

                    <button type="reset" class="btn-reset">
                        <i class="fas fa-rotate-left me-2"></i>
                        Reset Form
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
