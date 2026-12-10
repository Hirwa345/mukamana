
<?php
require_once __DIR__ . '/config.php';

requireLogin();

// ============================================
// INITIALIZE VARIABLES
// ============================================

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$products = [];
$categories = [];

$totalProducts = 0;
$totalValue = 0;
$totalStock = 0;

$error = '';

$message = $_GET['msg'] ?? '';
$type = $_GET['type'] ?? 'success';

// WhatsApp number: Replace with your real number
$whatsappNumber = '2507XXXXXXXX';

// Allow safe alert types
$allowedTypes = ['success', 'danger', 'warning', 'info'];

if (!in_array($type, $allowedTypes, true)) {
    $type = 'success';
}

// ============================================
// DATABASE OPERATIONS
// ============================================

try {

    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $totalProducts = (int)$stmt->fetchColumn();

    // Total inventory value
    $stmt = $pdo->query(
        "SELECT COALESCE(SUM(price * quantity), 0) FROM products"
    );

    $totalValue = (float)$stmt->fetchColumn();

    // Total stock
    $stmt = $pdo->query(
        "SELECT COALESCE(SUM(quantity), 0) FROM products"
    );

    $totalStock = (int)$stmt->fetchColumn();

    // Get categories
    $stmt = $pdo->query(
        "SELECT DISTINCT category
         FROM products
         WHERE category IS NOT NULL
         AND category != ''
         ORDER BY category ASC"
    );

    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Product search and category filter
    $sql = "SELECT * FROM products WHERE 1=1";

    $params = [];

    if ($search !== '') {

        $sql .= " AND (
            product_name LIKE ?
            OR description LIKE ?
        )";

        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($category !== '') {

        $sql .= " AND category = ?";

        $params[] = $category;
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = "Unable to load products. Please check your database and table structure.";

}

// ============================================
// HTML ESCAPING FUNCTION
// ============================================

function e($value): string {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Online Product Management System</title>

    <!-- BOOTSTRAP CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- FONT AWESOME -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    >

    <!-- GOOGLE FONTS -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5f7fb;
            font-family: 'Inter', sans-serif;
            color: #1e293b;
        }

        /* =================================
           NAVIGATION BAR
        ================================= */

        .navbar {
            background: #14213d;
            padding: 15px 25px;
        }

        .navbar-brand {
            color: white !important;
            font-size: 21px;
            font-weight: 800;
        }

        .navbar-brand i {
            color: #60a5fa;
        }

        .navbar .nav-link {
            color: #dbeafe !important;
            font-weight: 500;
            padding: 10px 15px;
            border-radius: 7px;
            transition: .3s;
        }

        .navbar .nav-link:hover,
        .navbar .nav-link.active {
            background: #2563eb;
            color: white !important;
        }

        /* =================================
           MAIN CONTAINER
        ================================= */

        .main-container {
            padding: 30px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 800;
            color: #14213d;
        }

        .page-description {
            color: #64748b;
            font-size: 14px;
        }

        /* =================================
           BUTTONS
        ================================= */

        .btn-primary {
            background: #2563eb;
            border: none;
            border-radius: 8px;
            padding: 11px 18px;
            font-weight: 600;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        /* =================================
           STATISTICS CARDS
        ================================= */

        .stat-card {
            background: white;
            border: none;
            border-radius: 14px;
            padding: 23px;
            height: 100%;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
            transition: .3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 22px rgba(0,0,0,.08);
        }

        .stat-label {
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
        }

        .stat-number {
            font-size: 27px;
            font-weight: 800;
            color: #14213d;
            margin-top: 8px;
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 12px;
            font-size: 22px;
        }

        .blue-icon {
            background: #dbeafe;
            color: #2563eb;
        }

        .green-icon {
            background: #dcfce7;
            color: #16a34a;
        }

        .orange-icon {
            background: #ffedd5;
            color: #ea580c;
        }

        /* =================================
           CONTENT SECTION
        ================================= */

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
        }

        .section-heading {
            font-size: 19px;
            font-weight: 700;
            color: #14213d;
        }

        /* =================================
           SEARCH AND FILTER
        ================================= */

        .form-control,
        .form-select {
            border-radius: 8px;
            padding: 11px 13px;
            border: 1px solid #e2e8f0;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,.10);
        }

        /* =================================
           PRODUCT CARDS
        ================================= */

        .product-card {
            border: 1px solid #edf0f5;
            border-radius: 13px;
            overflow: hidden;
            height: 100%;
            background: white;
            transition: .3s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 9px 25px rgba(0,0,0,.08);
        }

        /* Product image container */

        .product-image-container {
            position: relative;
            width: 100%;
            height: 190px;
            overflow: hidden;
            background: #f1f5f9;
        }

        .product-image {
            width: 100%;
            height: 190px;
            object-fit: cover;
            display: block;
            transition: .3s;
        }

        .product-card:hover .product-image {
            transform: scale(1.04);
        }

        /* No image */

        .no-image {
            width: 100%;
            height: 190px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eff4fa;
            color: #94a3b8;
            font-size: 45px;
        }

        /* =================================
           WHATSAPP BUTTON ON PRODUCT IMAGE
        ================================= */

        .whatsapp-btn {
            position: absolute;
            bottom: 12px;
            right: 12px;

            width: 48px;
            height: 48px;

            background: #25D366;

            border-radius: 50%;

            display: flex;
            justify-content: center;
            align-items: center;

            text-decoration: none;

            box-shadow: 0 3px 10px rgba(0,0,0,.25);

            transition: .3s;

            z-index: 5;
        }

        .whatsapp-btn:hover {
            background: #128C7E;
            transform: scale(1.1);
        }

        .whatsapp-btn i {
            color: white;
            font-size: 27px;
        }

        /* =================================
           PRODUCT INFORMATION
        ================================= */

        .product-name {
            font-size: 17px;
            font-weight: 700;
            color: #14213d;
        }

        .product-description {
            font-size: 13px;
            color: #64748b;
            min-height: 40px;
        }

        .product-price {
            color: #2563eb;
            font-size: 21px;
            font-weight: 800;
        }

        .category-label {
            background: #eff6ff;
            color: #2563eb;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .stock-label {
            font-size: 12px;
            font-weight: 700;
        }

        .action-buttons .btn {
            font-size: 12px;
            font-weight: 600;
            border-radius: 7px;
            padding: 8px 12px;
        }

        /* =================================
           CATEGORIES SECTION
        ================================= */

        .categories-section {
            background: #f8f9ff;
            border-radius: 14px;
            padding: 28px;
            margin-bottom: 24px;
        }

        .categories-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .categories-header h3 {
            color: #14213d;
            font-size: 25px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .categories-header p {
            color: #64748b;
            margin-bottom: 0;
        }

        .category-container {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(180px, 1fr)
            );
            gap: 16px;
        }

        .category-card {
            display: block;
            padding: 22px 16px;
            background: #fff;
            border: 1px solid #e8edf5;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            transition: .25s ease;
        }

        .category-card:hover {
            transform: translateY(-4px);
            border-color: #2563eb;
            box-shadow: 0 8px 20px rgba(37,99,235,.09);
        }

        .category-card i {
            display: block;
            color: #2563eb;
            font-size: 27px;
            margin-bottom: 12px;
        }

        .category-card h4 {
            color: #14213d;
            font-size: 16px;
            font-weight: 700;
            margin: 0;
        }

        .category-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 30px 12px;
            color: #64748b;
        }

        /* =================================
           EMPTY PRODUCTS
        ================================= */

        .empty-state {
            padding: 55px 15px;
            text-align: center;
        }

        .empty-state i {
            font-size: 55px;
            color: #cbd5e1;
            margin-bottom: 18px;
        }

        /* =================================
           FOOTER
        ================================= */

        footer {
            text-align: center;
            color: #94a3b8;
            padding: 25px;
            font-size: 13px;
        }

        /* =================================
           RESPONSIVE DESIGN
        ================================= */

        @media(max-width: 768px) {

            .main-container {
                padding: 18px;
            }

            .page-title {
                font-size: 23px;
            }

            .content-card {
                padding: 16px;
            }

            .navbar {
                padding: 12px 15px;
            }

            .categories-section {
                padding: 18px;
            }

            .categories-header h3 {
                font-size: 21px;
            }

        }

    </style>

</head>

<body>

<!-- ==========================================
     NAVIGATION BAR
=========================================== -->

<nav class="navbar navbar-expand-lg navbar-dark">

    <div class="container-fluid">

        <a class="navbar-brand" href="index.php">

            <i class="fas fa-store me-2"></i>

            Product Management

        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu"
        >

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">

                    <a class="nav-link active" href="index.php">

                        <i class="fas fa-chart-line me-1"></i>
                        Dashboard

                    </a>

                </li>

                <li class="nav-item">

                    <a class="nav-link" href="add_product.php">

                        <i class="fas fa-plus-circle me-1"></i>
                        Add Product

                    </a>

                </li>

                <li class="nav-item">

                    <a class="nav-link" href="logout.php">

                        <i class="fas fa-sign-out-alt me-1"></i>
                        Logout

                    </a>

                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- ==========================================
     MAIN CONTENT
=========================================== -->

<div class="container-fluid main-container">


    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h2 class="page-title">
                Welcome to Dashboard
            </h2>

            <p class="page-description mb-0">
                Manage your products, monitor inventory and grow your business.
            </p>

        </div>

        <a href="add_product.php" class="btn btn-primary">

            <i class="fas fa-plus me-2"></i>
            Add New Product

        </a>

    </div>


    <!-- ALERT MESSAGES -->

    <?php if ($message !== ''): ?>

        <div class="alert alert-<?php echo e($type); ?> alert-dismissible fade show">

            <?php echo e($message); ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>


    <!-- DATABASE ERROR -->

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">

            <i class="fas fa-exclamation-circle me-2"></i>

            <?php echo e($error); ?>

        </div>

    <?php endif; ?>


    <!-- ==========================================
         STATISTICS CARDS
    =========================================== -->

    <div class="row g-4 mb-4">


        <!-- TOTAL PRODUCTS -->

        <div class="col-md-6 col-xl-4">

            <div class="stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>

                        <div class="stat-label">
                            TOTAL PRODUCTS
                        </div>

                        <div class="stat-number">
                            <?php echo $totalProducts; ?>
                        </div>

                        <small class="text-muted">
                            Registered products
                        </small>

                    </div>

                    <div class="stat-icon blue-icon">

                        <i class="fas fa-box"></i>

                    </div>

                </div>

            </div>

        </div>


        <!-- INVENTORY VALUE -->

        <div class="col-md-6 col-xl-4">

            <div class="stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>

                        <div class="stat-label">
                            INVENTORY VALUE
                        </div>

                        <div class="stat-number">
                            <?php echo number_format($totalValue, 2); ?>
                        </div>

                        <small class="text-muted">
                            Total stock value (RWF)
                        </small>

                    </div>

                    <div class="stat-icon green-icon">

                        <i class="fas fa-money-bill-wave"></i>

                    </div>

                </div>

            </div>

        </div>


        <!-- TOTAL STOCK -->

        <div class="col-md-6 col-xl-4">

            <div class="stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>

                        <div class="stat-label">
                            TOTAL STOCK
                        </div>

                        <div class="stat-number">
                            <?php echo $totalStock; ?>
                        </div>

                        <small class="text-muted">
                            Items available in inventory
                        </small>

                    </div>

                    <div class="stat-icon orange-icon">

                        <i class="fas fa-warehouse"></i>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- ==========================================
         CATEGORIES SECTION
    =========================================== -->

    <section class="categories-section">

        <div class="categories-header">

            <h3>

                <i class="fas fa-shopping-basket me-2"></i>

                Explore Our Categories

            </h3>

            <p>
                Find your favorite products from our available categories.
            </p>

        </div>


        <div class="category-container">

            <?php if (!empty($categories)): ?>

                <?php foreach ($categories as $cat): ?>

                    <a
                        class="category-card"
                        href="index.php?category=<?php echo urlencode($cat); ?>"
                    >

                        <i class="fas fa-box-open"></i>

                        <h4>
                            <?php echo e($cat); ?>
                        </h4>

                    </a>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="category-empty">

                    <i class="fas fa-box-open fa-3x mb-3"></i>

                    <h5 class="fw-bold text-dark">
                        No Categories Found
                    </h5>

                    <p class="mb-0">
                        Add a product and enter its category to display categories here.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- ==========================================
         SEARCH AND FILTER
    =========================================== -->

    <div class="content-card mb-4">

        <h5 class="section-heading mb-3">

            <i class="fas fa-search me-2 text-primary"></i>

            Find Your Products

        </h5>


        <form action="index.php" method="GET">

            <div class="row g-3">


                <!-- SEARCH INPUT -->

                <div class="col-md-6">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search by product name or description..."
                        value="<?php echo e($search); ?>"
                    >

                </div>


                <!-- CATEGORY FILTER -->

                <div class="col-md-4">

                    <select name="category" class="form-select">

                        <option value="">
                            All Categories
                        </option>

                        <?php foreach ($categories as $cat): ?>

                            <option
                                value="<?php echo e($cat); ?>"
                                <?php echo $category === $cat ? 'selected' : ''; ?>
                            >

                                <?php echo e($cat); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- SEARCH BUTTON -->

                <div class="col-md-2 d-grid">

                    <button type="submit" class="btn btn-primary">

                        <i class="fas fa-search me-2"></i>

                        Search

                    </button>

                </div>

            </div>

        </form>


        <!-- CLEAR FILTERS -->

        <?php if ($search !== '' || $category !== ''): ?>

            <div class="mt-3">

                <a href="index.php" class="text-decoration-none small">

                    <i class="fas fa-times-circle me-1"></i>

                    Clear filters

                </a>

            </div>

        <?php endif; ?>

    </div>


    <!-- ==========================================
         PRODUCTS SECTION
    =========================================== -->

    <div class="content-card">


        <!-- PRODUCT HEADER -->

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

            <div>

                <h5 class="section-heading mb-1">

                    <i class="fas fa-boxes me-2 text-primary"></i>

                    Our Products

                </h5>

                <small class="text-muted">
                    Browse and manage your inventory
                </small>

            </div>


            <span class="badge bg-primary rounded-pill px-3 py-2">

                <?php echo count($products); ?> Products

            </span>

        </div>


        <!-- PRODUCT GRID -->

        <div class="row g-4">


            <?php if (empty($products)): ?>


                <!-- EMPTY PRODUCTS -->

                <div class="col-12">

                    <div class="empty-state">

                        <i class="fas fa-box-open d-block"></i>

                        <h5 class="fw-bold">
                            No Products Found
                        </h5>

                        <p class="text-muted">

                            There are no products matching your search.
                            Start by adding your first product.

                        </p>

                        <a href="add_product.php" class="btn btn-primary">

                            <i class="fas fa-plus me-2"></i>

                            Add Your First Product

                        </a>

                    </div>

                </div>


            <?php else: ?>


                <!-- LOOP THROUGH PRODUCTS -->

                <?php foreach ($products as $product): ?>


                    <div class="col-sm-6 col-lg-4 col-xl-3">

                        <div class="product-card">


                            <!-- PRODUCT IMAGE CONTAINER -->

                            <div class="product-image-container">


                                <?php if (!empty($product['image'])): ?>


                                    <img
                                        src="<?php echo e($product['image']); ?>"
                                        class="product-image"
                                        alt="<?php echo e($product['product_name']); ?>"
                                        loading="lazy"
                                    >


                                <?php else: ?>


                                    <div class="no-image">

                                        <i class="fas fa-image"></i>

                                    </div>


                                <?php endif; ?>


                                <!-- WHATSAPP BUTTON ON IMAGE -->

                                <a
                                    href="https://wa.me/<?php echo e($whatsappNumber); ?>?text=<?php echo urlencode('Hello, I am interested in ' . $product['product_name'] . '. Please provide more information.'); ?>"
                                    class="whatsapp-btn"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    title="Contact us about this product on WhatsApp"
                                >

                                    <i class="fab fa-whatsapp"></i>

                                </a>


                            </div>


                            <!-- PRODUCT INFORMATION -->

                            <div class="p-3">


                                <!-- CATEGORY AND STOCK -->

                                <div class="d-flex justify-content-between align-items-center mb-2">

                                    <span class="category-label">

                                        <?php echo e($product['category'] ?? 'Uncategorized'); ?>

                                    </span>


                                    <?php if ((int)$product['quantity'] > 0): ?>


                                        <span class="stock-label text-success">

                                            <i class="fas fa-check-circle"></i>

                                            In Stock

                                        </span>


                                    <?php else: ?>


                                        <span class="stock-label text-danger">

                                            <i class="fas fa-times-circle"></i>

                                            Out of Stock

                                        </span>


                                    <?php endif; ?>

                                </div>


                                <!-- PRODUCT NAME -->

                                <h6 class="product-name">

                                    <?php echo e($product['product_name']); ?>

                                </h6>


                                <!-- PRODUCT DESCRIPTION -->

                                <p class="product-description">

                                    <?php

                                    $description = $product['description'] ?? '';

                                    echo e(
                                        strlen($description) > 85
                                        ? substr($description, 0, 85) . '...'
                                        : $description
                                    );

                                    ?>

                                </p>


                                <!-- PRODUCT PRICE -->

                                <div class="product-price mb-2">

                                    <?php echo number_format((float)$product['price'], 2); ?>

                                    RWF

                                </div>


                                <!-- AVAILABLE QUANTITY -->

                                <p class="small text-muted mb-3">

                                    <i class="fas fa-cubes me-1"></i>

                                    Available Quantity:

                                    <strong>

                                        <?php echo (int)$product['quantity']; ?>

                                    </strong>

                                </p>


                                <!-- EDIT AND DELETE BUTTONS -->

                                <div class="d-flex gap-2 action-buttons">


                                    <!-- EDIT -->

                                    <a
                                        href="edit_product.php?id=<?php echo (int)$product['id']; ?>"
                                        class="btn btn-warning flex-fill"
                                    >

                                        <i class="fas fa-edit me-1"></i>

                                        Edit

                                    </a>


                                    <!-- DELETE -->

                                    <a
                                        href="delete_product.php?id=<?php echo (int)$product['id']; ?>"
                                        class="btn btn-danger flex-fill"
                                        onclick="return confirm('Are you sure you want to delete this product?');"
                                    >

                                        <i class="fas fa-trash me-1"></i>

                                        Delete

                                    </a>


                                </div>


                            </div>

                        </div>

                    </div>


                <?php endforeach; ?>


            <?php endif; ?>


        </div>

    </div>


</div>


<!-- ==========================================
     FOOTER
=========================================== -->

<footer>

    <p class="mb-0">

        &copy; <?php echo date('Y'); ?>

        <strong>Online Product Management System</strong>.

        All Rights Reserved.

    </p>

</footer>


<!-- ==========================================
     BOOTSTRAP JAVASCRIPT
=========================================== -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


</body>

</html>
