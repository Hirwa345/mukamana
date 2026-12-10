
<?php
require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| ONLINE PRODUCT MANAGEMENT SYSTEM
| PRODUCT SEARCH PAGE
|--------------------------------------------------------------------------
*/

// Get search values
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$minPrice = trim($_GET['min_price'] ?? '');
$maxPrice = trim($_GET['max_price'] ?? '');

// Product categories
$categories = [
    'Electronics',
    'Clothing',
    'Food',
    'Furniture',
    'Books',
    'Accessories',
    'Shoes',
    'Beauty',
    'Home Appliances',
    'Sports',
    'Automotive',
    'Baby Products',
    'Home Decoration',
    'Garden',
    'Computer Accessories',
    'Other'
];

$errors = [];
$products = [];

/*
|--------------------------------------------------------------------------
| SAFE OUTPUT FUNCTION
|--------------------------------------------------------------------------
*/

function searchEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| VALIDATE SEARCH INPUTS
|--------------------------------------------------------------------------
*/

if ($minPrice !== '') {
    if (!is_numeric($minPrice) || (float)$minPrice < 0) {
        $errors[] = 'Enter a valid minimum price.';
    }
}

if ($maxPrice !== '') {
    if (!is_numeric($maxPrice) || (float)$maxPrice < 0) {
        $errors[] = 'Enter a valid maximum price.';
    }
}

if (
    $minPrice !== '' &&
    $maxPrice !== '' &&
    is_numeric($minPrice) &&
    is_numeric($maxPrice) &&
    (float)$minPrice > (float)$maxPrice
) {
    $errors[] = 'Minimum price cannot be greater than maximum price.';
}

if (
    $category !== '' &&
    !in_array($category, $categories, true)
) {
    $errors[] = 'Please select a valid product category.';
}

/*
|--------------------------------------------------------------------------
| SEARCH PRODUCTS FROM DATABASE
|--------------------------------------------------------------------------
*/

if (empty($errors)) {

    $sql = "
        SELECT
            id,
            product_name,
            description,
            price,
            quantity,
            category,
            image
        FROM products
        WHERE 1 = 1
    ";

    $params = [];

    // Search by product name or description
    if ($search !== '') {

        $sql .= "
            AND (
                product_name LIKE :search_name
                OR description LIKE :search_description
            )
        ";

        $params['search_name'] = '%' . $search . '%';
        $params['search_description'] = '%' . $search . '%';
    }

    // Filter by category
    if ($category !== '') {

        $sql .= " AND category = :category";

        $params['category'] = $category;
    }

    // Filter by minimum price
    if ($minPrice !== '' && is_numeric($minPrice)) {

        $sql .= " AND price >= :min_price";

        $params['min_price'] = (float)$minPrice;
    }

    // Filter by maximum price
    if ($maxPrice !== '' && is_numeric($maxPrice)) {

        $sql .= " AND price <= :max_price";

        $params['max_price'] = (float)$maxPrice;
    }

    $sql .= " ORDER BY created_at DESC";

    try {

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $errors[] = 'Unable to search products. Please try again later.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Search and discover products in our online store.">

    <title>Search Products | Online Product Management</title>

    <!-- BOOTSTRAP CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- CUSTOM CSS -->
    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<!-- =====================================================
     NAVIGATION BAR
===================================================== -->

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand fw-bold" href="index.php">
            Online Product Management
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavbar"
            aria-controls="mainNavbar"
            aria-expanded="false"
            aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">

                    <a class="nav-link" href="index.php">
                        Home
                    </a>

                </li>

                <li class="nav-item">

                    <a class="nav-link active"
                       aria-current="page"
                       href="search.php">

                        Search Products

                    </a>

                </li>

                <li class="nav-item">

                    <a class="nav-link" href="admin/login.php">
                        Admin Login
                    </a>

                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- =====================================================
     MAIN PAGE CONTENT
===================================================== -->

<div class="container py-5">

    <!-- PAGE HEADING -->

    <div class="text-center mb-5">

        <h1 class="fw-bold">
            Find Your Products
        </h1>

        <p class="text-muted">
            Search and filter products from our online store.
        </p>

    </div>


    <!-- =================================================
         SEARCH FORM
    ================================================== -->

    <div class="card shadow-sm border-0 mb-5">

        <div class="card-body p-4">

            <form action="search.php" method="GET">

                <div class="row g-3">

                    <!-- PRODUCT SEARCH -->

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Product Name or Description
                        </label>

                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Search products..."
                            value="<?= searchEscape($search) ?>"
                        >

                    </div>


                    <!-- CATEGORY FILTER -->

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Product Category
                        </label>

                        <select
                            name="category"
                            class="form-select">

                            <option value="">
                                All Categories
                            </option>

                            <?php foreach ($categories as $item): ?>

                                <option
                                    value="<?= searchEscape($item) ?>"
                                    <?= $category === $item ? 'selected' : '' ?>>

                                    <?= searchEscape($item) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- MINIMUM PRICE -->

                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Minimum Price
                        </label>

                        <input
                            type="number"
                            name="min_price"
                            class="form-control"
                            min="0"
                            step="0.01"
                            placeholder="Minimum price"
                            value="<?= searchEscape($minPrice) ?>"
                        >

                    </div>


                    <!-- MAXIMUM PRICE -->

                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Maximum Price
                        </label>

                        <input
                            type="number"
                            name="max_price"
                            class="form-control"
                            min="0"
                            step="0.01"
                            placeholder="Maximum price"
                            value="<?= searchEscape($maxPrice) ?>"
                        >

                    </div>


                    <!-- SEARCH BUTTON -->

                    <div class="col-md-4 d-flex align-items-end">

                        <button
                            type="submit"
                            class="btn btn-primary w-100">

                            Search Products

                        </button>

                    </div>

                </div>


                <!-- CLEAR FILTERS -->

                <div class="mt-3">

                    <a
                        href="search.php"
                        class="btn btn-outline-secondary btn-sm">

                        Clear Filters

                    </a>

                </div>

            </form>

        </div>

    </div>


    <!-- =================================================
         SEARCH RESULTS
    ================================================== -->

    <div class="d-flex justify-content-between
                align-items-center mb-4 flex-wrap gap-2">

        <h3 class="fw-bold mb-0">
            Search Results
        </h3>

        <span class="badge bg-primary">
            <?= count($products) ?> Products Found
        </span>

    </div>


    <!-- ERROR MESSAGES -->

    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger">

            <?php foreach ($errors as $error): ?>

                <p class="mb-1">
                    <?= searchEscape($error) ?>
                </p>

            <?php endforeach; ?>

        </div>


    <!-- NO PRODUCTS FOUND -->

    <?php elseif (empty($products)): ?>

        <div class="alert alert-info text-center p-4">

            <h5>
                No Products Found
            </h5>

            <p class="mb-0">
                Try another product name or change your filters.
            </p>

        </div>


    <!-- DISPLAY PRODUCTS -->

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($products as $product): ?>

                <?php

                // Get safe image filename
                $imageName = basename(
                    (string)($product['image'] ?? '')
                );

                $imagePath = __DIR__ . '/uploads/' . $imageName;

                $imageUrl = 'uploads/' . rawurlencode($imageName);

                ?>

                <div class="col-sm-6 col-md-4 col-lg-3">

                    <div class="card h-100 shadow-sm product-card">

                        <!-- PRODUCT IMAGE -->

                        <?php if (
                            $imageName !== '' &&
                            is_file($imagePath)
                        ): ?>

                            <img
                                src="<?= searchEscape($imageUrl) ?>"
                                class="card-img-top"
                                alt="<?= searchEscape($product['product_name']) ?>"
                                style="height:200px; object-fit:cover;"
                            >

                        <?php else: ?>

                            <div
                                class="bg-light d-flex justify-content-center
                                       align-items-center"
                                style="height:200px;">

                                <span class="text-muted">
                                    No Image Available
                                </span>

                            </div>

                        <?php endif; ?>


                        <!-- PRODUCT INFORMATION -->

                        <div class="card-body d-flex flex-column">

                            <h5 class="card-title fw-bold">

                                <?= searchEscape(
                                    $product['product_name']
                                ) ?>

                            </h5>


                            <p class="text-muted small mb-2">

                                <?= searchEscape(
                                    $product['category']
                                ) ?>

                            </p>


                            <p class="card-text">

                                <?= searchEscape(
                                    mb_strimwidth(
                                        (string)$product['description'],
                                        0,
                                        90,
                                        '...'
                                    )
                                ) ?>

                            </p>


                            <h5 class="text-primary fw-bold">

                                <?= number_format(
                                    (float)$product['price'],
                                    2
                                ) ?>

                            </h5>


                            <p class="small text-muted">

                                Stock:
                                <?= (int)$product['quantity'] ?>

                            </p>


                            <!-- VIEW PRODUCT DETAILS -->

                            <a
                                href="product.php?id=<?= (int)$product['id'] ?>"
                                class="btn btn-primary mt-auto">

                                View Details

                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>


<!-- =====================================================
     FOOTER
===================================================== -->

<footer class="bg-dark text-white text-center py-3">

    <div class="container">

        <p class="mb-0">

            &copy; <?= date('Y') ?>

            Online Product Management System.

            All Rights Reserved.

        </p>

    </div>

</footer>


<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="assets/script.js"></script>

</body>

</html>
