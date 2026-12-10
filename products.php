
<?php
require_once __DIR__ . '/config.php';

// Make sure the session is available
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================
// HELPER FUNCTIONS
// =====================================

if (!function_exists('escapeOutput')) {
    function escapeOutput($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('productImage')) {
    function productImage($image): string
    {
        $image = basename((string)$image);

        if ($image !== '' && is_file(__DIR__ . '/uploads/' . $image)) {
            return 'uploads/' . rawurlencode($image);
        }

        return '';
    }
}

// =====================================
// SEARCH AND CATEGORY FILTERS
// =====================================

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$products = [];
$categories = [];
$error = '';

try {

    // Get available categories
    $categoryStmt = $pdo->query("
        SELECT DISTINCT category
        FROM products
        WHERE category IS NOT NULL
        AND category != ''
        ORDER BY category ASC
    ");

    $categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);

    // Get products
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (
            product_name LIKE ?
            OR description LIKE ?
            OR category LIKE ?
        )";

        $keyword = "%{$search}%";

        $params[] = $keyword;
        $params[] = $keyword;
        $params[] = $keyword;
    }

    if ($category !== '') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());
    $error = "Unable to load products. Please try again later.";

}

$totalProducts = count($products);
$isAdmin = !empty($_SESSION['admin_id']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Products | Online Shop</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        :root {
            --primary: #1264e8;
            --dark: #17243b;
            --muted: #718096;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #fff;
            color: var(--dark);
        }

        /* NAVBAR */

        .navbar {
            background: #fff;
            padding: 17px 0;
            box-shadow: 0 3px 20px rgba(0,0,0,.06);
        }

        .navbar-brand {
            font-size: 25px;
            font-weight: 800;
            color: var(--primary) !important;
        }

        .navbar-brand i {
            margin-right: 8px;
        }

        .nav-link {
            font-weight: 500;
            color: #38465b !important;
            margin-left: 20px;
        }

        .nav-link:hover {
            color: var(--primary) !important;
        }

        .nav-login {
            background: var(--primary);
            color: white !important;
            padding: 10px 20px !important;
            border-radius: 8px;
        }

        /* HERO */

        .hero {
            padding: 85px 0;
            background:
                radial-gradient(circle at 90% 20%, rgba(255,255,255,.16), transparent 30%),
                linear-gradient(120deg, #0754cf, #2585fa);
            color: white;
        }

        .hero-content {
            max-width: 680px;
        }

        .hero-label {
            display: inline-block;
            background: rgba(255,255,255,.16);
            padding: 9px 17px;
            border-radius: 30px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-size: clamp(35px, 5vw, 55px);
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 20px;
        }

        .hero p {
            font-size: 16px;
            line-height: 1.9;
            color: #e8f1ff;
        }

        .hero-btn {
            display: inline-block;
            background: white;
            color: var(--primary);
            text-decoration: none;
            padding: 14px 27px;
            border-radius: 9px;
            font-weight: 600;
            margin-top: 18px;
            transition: .3s;
        }

        .hero-btn:hover {
            background: #eaf2ff;
            transform: translateY(-3px);
            color: #084dbd;
        }

        .hero-icon {
            font-size: 155px;
            text-align: center;
        }

        /* BENEFITS */

        .benefits {
            padding: 28px 0;
            border-bottom: 1px solid #edf0f5;
        }

        .benefit-item {
            display: flex;
            align-items: center;
            gap: 14px;
            justify-content: center;
        }

        .benefit-item i {
            font-size: 27px;
            color: var(--primary);
        }

        .benefit-item h6 {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
        }

        .benefit-item small {
            color: var(--muted);
            font-size: 11px;
        }

        /* PRODUCTS SECTION */

        .products-section {
            padding: 75px 0;
            background: #f8faff;
        }

        .section-heading {
            text-align: center;
            margin-bottom: 40px;
        }

        .section-heading span {
            color: var(--primary);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .section-heading h2 {
            font-size: 34px;
            font-weight: 800;
            margin: 12px 0;
        }

        .section-heading p {
            color: var(--muted);
            font-size: 14px;
        }

        /* SEARCH */

        .search-box {
            background: white;
            padding: 20px;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,.045);
            margin-bottom: 35px;
        }

        .search-box .form-control,
        .search-box .form-select {
            min-height: 49px;
            border: 1px solid #e0e6ef;
            border-radius: 8px;
            font-size: 13px;
        }

        .search-btn {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            min-height: 49px;
            width: 100%;
            font-weight: 600;
        }

        .search-btn:hover {
            background: #084dbd;
        }

        /* PRODUCT CARDS */

        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            height: 100%;
            border: 1px solid #edf0f5;
            transition: .3s ease;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(20,60,120,.12);
        }

        .product-image {
            height: 225px;
            background: #edf3fc;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: .5s;
        }

        .product-card:hover .product-image img {
            transform: scale(1.07);
        }

        .no-image {
            font-size: 65px;
            color: #a9bddb;
        }

        .product-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            background: #e5f0ff;
            color: var(--primary);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .product-content {
            padding: 20px;
        }

        .product-category {
            font-size: 11px;
            color: var(--primary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .product-name {
            font-size: 17px;
            font-weight: 700;
            margin: 10px 0;
        }

        .product-description {
            font-size: 12px;
            color: var(--muted);
            line-height: 1.7;
            min-height: 42px;
        }

        .product-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-top: 18px;
            padding-top: 15px;
            border-top: 1px solid #edf0f5;
        }

        .product-price {
            color: var(--primary);
            font-size: 20px;
            font-weight: 800;
        }

        .stock {
            font-size: 11px;
            font-weight: 600;
        }

        .in-stock {
            color: #159957;
        }

        .out-stock {
            color: #dc3545;
        }

        /* EDIT AND DELETE BUTTONS */

        .product-actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
            padding-top: 15px;
            border-top: 1px solid #edf0f5;
        }

        .product-actions .btn {
            flex: 1;
            padding: 10px 8px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            transition: .3s ease;
        }

        .product-actions .btn-warning {
            background: #ffc107;
            border-color: #ffc107;
            color: #17243b;
        }

        .product-actions .btn-warning:hover {
            background: #e5a900;
            border-color: #e5a900;
            color: #17243b;
            transform: translateY(-2px);
        }

        .product-actions .btn-danger {
            background: #dc3545;
            border-color: #dc3545;
        }

        .product-actions .btn-danger:hover {
            background: #bb2635;
            border-color: #bb2635;
            transform: translateY(-2px);
        }

        /* EMPTY STATE */

        .empty-state {
            background: white;
            text-align: center;
            padding: 65px 20px;
            border-radius: 15px;
            border: 1px solid #edf0f5;
        }

        .empty-state i {
            font-size: 55px;
            color: #b7c8e2;
            margin-bottom: 20px;
        }

        /* CTA */

        .cta-section {
            padding: 65px 0;
            background: white;
        }

        .cta-box {
            background: linear-gradient(120deg, #1059d5, #2585fa);
            border-radius: 18px;
            padding: 45px 35px;
            color: white;
            text-align: center;
        }

        .cta-box h2 {
            font-size: 29px;
            font-weight: 800;
        }

        /* FOOTER */

        footer {
            background: #13223b;
            color: white;
            padding: 45px 0 20px;
        }

        footer h5 {
            font-weight: 800;
            margin-bottom: 15px;
        }

        footer p {
            color: #b7c4d8;
            font-size: 13px;
            line-height: 1.9;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,.12);
            padding-top: 20px;
            margin-top: 25px;
            text-align: center;
            color: #b7c4d8;
            font-size: 12px;
        }

        /* RESPONSIVE */

        @media(max-width: 768px) {

            .hero {
                padding: 60px 0;
                text-align: center;
            }

            .hero-icon {
                font-size: 90px;
                margin-top: 35px;
            }

            .benefit-item {
                justify-content: flex-start;
                margin: 12px 0;
            }

            .products-section {
                padding: 50px 0;
            }

            .section-heading h2 {
                font-size: 27px;
            }

            .product-image {
                height: 200px;
            }

            .cta-box {
                padding: 35px 20px;
            }
        }

    </style>

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg sticky-top">

    <div class="container">

        <a class="navbar-brand" href="index.php">
            <i class="fas fa-store"></i> ONLINE SHOP
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="products.php">Products</a>
                </li>

                <?php if ($isAdmin): ?>

                    <li class="nav-item">
                        <a class="nav-link" href="home.php">
                            Dashboard
                        </a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="nav-link nav-login" href="login.php">
                            <i class="fas fa-user-shield"></i>
                            Admin Login
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</nav>

<!-- HERO SECTION -->

<section class="hero">

    <div class="container">

        <div class="row align-items-center">

            <div class="col-lg-8">

                <div class="hero-content">

                    <span class="hero-label">
                        <i class="fas fa-star"></i>
                        QUALITY PRODUCTS, BETTER PRICES
                    </span>

                    <h1>
                        Discover Quality Products
                        For Your Everyday Needs
                    </h1>

                    <p>
                        Shop smart. Find quality. Get the best value.
                        Explore our collection of carefully selected
                        products and enjoy a simple shopping experience.
                    </p>

                    <a href="#products" class="hero-btn">
                        Explore Products
                        <i class="fas fa-arrow-right ms-2"></i>
                    </a>

                </div>

            </div>

            <div class="col-lg-4">

                <div class="hero-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>

            </div>

        </div>

    </div>

</section>

<!-- BENEFITS -->

<section class="benefits">

    <div class="container">

        <div class="row">

            <div class="col-md-4">

                <div class="benefit-item">
                    <i class="fas fa-award"></i>

                    <div>
                        <h6>Quality Products</h6>
                        <small>Products selected with care</small>
                    </div>
                </div>

            </div>

            <div class="col-md-4">

                <div class="benefit-item">
                    <i class="fas fa-tags"></i>

                    <div>
                        <h6>Great Value</h6>
                        <small>Find products at great prices</small>
                    </div>
                </div>

            </div>

            <div class="col-md-4">

                <div class="benefit-item">
                    <i class="fas fa-headset"></i>

                    <div>
                        <h6>Customer Support</h6>
                        <small>We are here to help</small>
                    </div>
                </div>

            </div>

        </div>

    </div>

</section>

<!-- PRODUCTS -->

<section class="products-section" id="products">

    <div class="container">

        <div class="section-heading">

            <span>OUR COLLECTION</span>

            <h2>Explore Our Products</h2>

            <p>
                Find the products you need, all in one place.
            </p>

        </div>

        <!-- SEARCH FORM -->

        <div class="search-box">

            <form method="GET" action="products.php">

                <div class="row g-3 align-items-center">

                    <div class="col-lg-6">

                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search products by name or description..."
                            value="<?= escapeOutput($search) ?>"
                        >

                    </div>

                    <div class="col-lg-3">

                        <select name="category" class="form-select">

                            <option value="">All Categories</option>

                            <?php foreach ($categories as $cat): ?>

                                <option
                                    value="<?= escapeOutput($cat) ?>"
                                    <?= $category === $cat ? 'selected' : '' ?>
                                >
                                    <?= escapeOutput($cat) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-lg-3">

                        <button type="submit" class="search-btn">

                            <i class="fas fa-search me-2"></i>
                            Search Products

                        </button>

                    </div>

                </div>

            </form>

        </div>

        <!-- PRODUCT COUNT -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <h5 class="fw-bold mb-0">Our Latest Products</h5>

            <span class="text-secondary small">
                <?= $totalProducts ?> products found
            </span>

        </div>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">
                <?= escapeOutput($error) ?>
            </div>

        <?php elseif (empty($products)): ?>

            <div class="empty-state">

                <i class="fas fa-box-open"></i>

                <h4>No Products Found</h4>

                <p>
                    Sorry, we could not find products matching your search.
                    Try another search or category.
                </p>

                <a href="products.php" class="btn btn-primary mt-2">
                    View All Products
                </a>

            </div>

        <?php else: ?>

            <div class="row g-4">

                <?php foreach ($products as $product): ?>

                    <?php

                    $imagePath = productImage($product['image'] ?? '');
                    $quantity = (int)($product['quantity'] ?? 0);

                    ?>

                    <div class="col-xl-3 col-lg-4 col-md-6">

                        <div class="product-card">

                            <!-- PRODUCT IMAGE -->

                            <div class="product-image">

                                <?php if ($imagePath !== ''): ?>

                                    <img
                                        src="<?= escapeOutput($imagePath) ?>"
                                        alt="<?= escapeOutput($product['product_name']) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <div class="no-image">
                                        <i class="fas fa-image"></i>
                                    </div>

                                <?php endif; ?>

                                <span class="product-badge">
                                    <?= $quantity > 0 ? 'AVAILABLE' : 'SOLD OUT' ?>
                                </span>

                            </div>

                            <!-- PRODUCT DETAILS -->

                            <div class="product-content">

                                <div class="product-category">
                                    <?= escapeOutput($product['category'] ?? 'General') ?>
                                </div>

                                <h5 class="product-name">
                                    <?= escapeOutput($product['product_name']) ?>
                                </h5>

                                <p class="product-description">

                                    <?= escapeOutput(
                                        mb_strimwidth(
                                            (string)($product['description'] ?? ''),
                                            0,
                                            95,
                                            '...'
                                        )
                                    ) ?>

                                </p>

                                <!-- PRICE AND STOCK -->

                                <div class="product-bottom">

                                    <div class="product-price">
                                        <?= number_format((float)$product['price'], 2) ?>
                                    </div>

                                    <?php if ($quantity > 0): ?>

                                        <span class="stock in-stock">
                                            <i class="fas fa-check-circle"></i>
                                            In Stock
                                        </span>

                                    <?php else: ?>

                                        <span class="stock out-stock">
                                            <i class="fas fa-times-circle"></i>
                                            Out of Stock
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <!-- ADMIN EDIT AND DELETE BUTTONS -->

                                <?php if ($isAdmin): ?>

                                    <div class="product-actions">

                                        <!-- EDIT BUTTON -->

                                        <a
                                            href="product_form.php?id=<?= (int)$product['id'] ?>"
                                            class="btn btn-warning"
                                        >
                                            <i class="fas fa-edit"></i>
                                            Edit
                                        </a>

                                        <!-- DELETE BUTTON -->

                                        <form
                                            action="delete.php"
                                            method="POST"
                                            class="flex-fill"
                                            onsubmit="return confirm('Are you sure you want to delete this product?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$product['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= escapeOutput($_SESSION['csrf_token'] ?? '') ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-danger w-100"
                                            >
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</section>

<!-- CALL TO ACTION -->

<section class="cta-section">

    <div class="container">

        <div class="cta-box">

            <h2>Find What You Need Today!</h2>

            <p>
                Explore our available products and discover great value.
                Your next favourite product could be right here.
            </p>

            <a href="#products" class="hero-btn">
                Shop Now
                <i class="fas fa-arrow-right ms-2"></i>
            </a>

        </div>

    </div>

</section>

<!-- FOOTER -->

<footer>

    <div class="container">

        <div class="row">

            <div class="col-md-6">

                <h5>
                    <i class="fas fa-store"></i>
                    ONLINE SHOP
                </h5>

                <p>
                    Welcome to our online shop.
                    Discover quality products, explore our collection
                    and enjoy convenient shopping.
                </p>

            </div>

            <div class="col-md-3">

                <h5>Quick Links</h5>

                <p>
                    <a href="index.php" class="text-decoration-none text-light">
                        Home
                    </a>
                </p>

                <p>
                    <a href="products.php" class="text-decoration-none text-light">
                        Products
                    </a>
                </p>

                <p>
                    <a href="login.php" class="text-decoration-none text-light">
                        Admin Login
                    </a>
                </p>

            </div>

            <div class="col-md-3">

                <h5>Shopping</h5>

                <p>Quality Products</p>
                <p>Great Value</p>
                <p>Customer Experience</p>

            </div>

        </div>

        <div class="footer-bottom">

            &copy; <?= date('Y') ?> Online Shop.
            All Rights Reserved.

        </div>

    </div>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
