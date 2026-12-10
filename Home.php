
<?php
require_once __DIR__ . '/config.php';
requireLogin();

/* DASHBOARD STATISTICS */

$totalProducts = (int) $pdo->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();

$totalStock = (int) $pdo->query(
    "SELECT COALESCE(SUM(quantity), 0) FROM products"
)->fetchColumn();

$totalValue = (float) $pdo->query(
    "SELECT COALESCE(SUM(price * quantity), 0) FROM products"
)->fetchColumn();

$totalCategories = (int) $pdo->query(
    "SELECT COUNT(DISTINCT category)
     FROM products
     WHERE category IS NOT NULL AND TRIM(category) != ''"
)->fetchColumn();

/* LATEST FIVE PRODUCTS */

$recentProducts = $pdo->query(
    "SELECT * FROM products
     ORDER BY created_at DESC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

/* PRODUCT CHART DATA */

$chartQuery = "
    SELECT
        COALESCE(NULLIF(TRIM(category), ''), 'Uncategorized')
        AS category_name,
        COUNT(*) AS total_products
    FROM products
    GROUP BY category_name
    ORDER BY category_name
";

$chartStmt = $pdo->prepare($chartQuery);
$chartStmt->execute();

$categoryData = $chartStmt->fetchAll(PDO::FETCH_ASSOC);

$categoryLabels = [];
$productTotals = [];

foreach ($categoryData as $row) {
    $categoryLabels[] = $row['category_name'];
    $productTotals[] = (int) $row['total_products'];
}

/*
|--------------------------------------------------------------------------
| WHATSAPP SETTINGS
|--------------------------------------------------------------------------
| Replace this number with your actual WhatsApp number.
| Use country code without + or spaces.
*/

$whatsappNumber = "250788000000";

$whatsappMessage = "Hello, I am interested in your products.";

$whatsappLink = "https://wa.me/" . $whatsappNumber .
    "?text=" . urlencode($whatsappMessage);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin Dashboard | Online Product Management</title>

    <!-- BOOTSTRAP CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FONT AWESOME INCLUDING WHATSAPP ICON -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- CUSTOM CSS -->
    <link href="assets/style.css" rel="stylesheet">

    <!-- CHART JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        body {
            background: #f1f5fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
        }

        /* NAVBAR */

        .navbar {
            background: linear-gradient(100deg, #0866e8, #123778) !important;
            min-height: 70px;
        }

        .navbar-brand {
            font-size: 22px;
            font-weight: 800;
        }

        /* SIDEBAR */

        .sidebar {
            background: #102b50;
            min-height: calc(100vh - 70px);
            color: white;
        }

        .sidebar h5 {
            font-weight: bold;
            color: white;
        }

        .sidebar a {
            display: block;
            color: #e5efff;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 9px;
            font-weight: 600;
            transition: 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #0875f9;
            color: white;
        }

        .sidebar a i {
            width: 25px;
        }

        /* MAIN CONTENT */

        .main-content {
            padding: 30px;
        }

        /* STATISTICS CARDS */

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            border-left: 5px solid #0875f9;
            height: 100%;
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h6 {
            color: #64748b;
            font-weight: 600;
        }

        .stat-card h2 {
            color: #123778;
            font-weight: 800;
            margin-top: 12px;
        }

        .stat-icon {
            font-size: 28px;
            color: #0875f9;
            margin-bottom: 12px;
        }

        /* CONTENT CARDS */

        .content-card {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        /* CHART SECTION */

        .chart-section {
            background: white;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            margin-bottom: 35px;
        }

        .chart-section h4 {
            color: #123778;
            font-weight: 800;
        }

        .chart-container {
            position: relative;
            width: 100%;
            height: 350px;
            margin-top: 25px;
        }

        /* TABLE */

        .table thead th {
            background: #edf4ff;
            color: #123778;
            padding: 15px;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 14px;
        }

        .product-thumb {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
        }

        /* BUTTONS */

        .btn-primary {
            background: #0875f9;
            border: none;
            padding: 11px 20px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-primary:hover {
            background: #0754d6;
        }

        /* FOOTER */

        .main-footer {
            background: #102b50;
            color: white;
            padding: 35px 25px 15px;
            margin-top: 40px;
        }

        .main-footer h5 {
            font-weight: 800;
            margin-bottom: 15px;
        }

        .main-footer p,
        .main-footer a {
            color: #bdc8d8;
            font-size: 14px;
            text-decoration: none;
            line-height: 1.9;
        }

        .main-footer a:hover {
            color: #ffffff;
        }

        /* WHATSAPP FOOTER */

        .whatsapp-link i {
            color: #25D366;
            font-size: 20px;
            margin-right: 8px;
        }

        .whatsapp-link:hover {
            color: #25D366 !important;
        }

        /* FLOATING WHATSAPP BUTTON */

        .whatsapp-float {
            position: fixed;
            width: 60px;
            height: 60px;
            bottom: 25px;
            right: 25px;
            background: #25D366;
            color: white !important;
            border-radius: 50%;
            text-align: center;
            font-size: 35px;
            line-height: 60px;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
            text-decoration: none;
            transition: 0.3s;
        }

        .whatsapp-float:hover {
            background: #128C7E;
            color: white !important;
            transform: scale(1.1);
        }

        /* FOOTER BOTTOM */

        .footer-bottom {
            border-top: 1px solid #34445c;
            padding-top: 18px;
            margin-top: 20px;
            text-align: center;
            color: #bdc8d8;
            font-size: 13px;
        }

        /* RESPONSIVE DESIGN */

        @media(max-width: 767px) {

            .sidebar {
                min-height: auto;
            }

            .main-content {
                padding: 15px;
            }

            .navbar-brand {
                font-size: 16px;
            }

            .chart-container {
                height: 280px;
            }

            .stat-card {
                padding: 18px;
            }

            .whatsapp-float {
                width: 55px;
                height: 55px;
                line-height: 55px;
                font-size: 30px;
                bottom: 18px;
                right: 18px;
            }

        }

    </style>

</head>

<body>

<!-- NAVIGATION BAR -->

<nav class="navbar navbar-dark px-4">

    <a class="navbar-brand text-white" href="Home.php">

        <i class="fas fa-shopping-cart me-2"></i>

        Online Product Management

    </a>

    <div class="text-white">

        Welcome,

        <strong>
            <?= h($_SESSION['admin_name'] ?? 'Administrator') ?>
        </strong>

    </div>

</nav>


<div class="container-fluid">

    <div class="row">

        <!-- SIDEBAR -->

        <aside class="col-md-2 sidebar p-3">

            <h5 class="mb-4">

                <i class="fas fa-user-shield me-2"></i>

                ADMIN PANEL

            </h5>

            <a class="active" href="Home.php">

                <i class="fas fa-home"></i>

                Dashboard

            </a>

            <a href="products.php">

                <i class="fas fa-box"></i>

                Manage Products

            </a>

            <a href="product_form.php">

                <i class="fas fa-plus-circle"></i>

                Add Product

            </a>

            <a href="index.php">

                <i class="fas fa-store"></i>

                View Store

            </a>

            <a href="logout.php">

                <i class="fas fa-sign-out-alt"></i>

                Logout

            </a>

        </aside>


        <!-- MAIN CONTENT -->

        <main class="col-md-10 main-content">

            <!-- PAGE HEADER -->

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap mb-4">

                <div>

                    <h2 class="fw-bold text-primary">

                        <i class="fas fa-chart-line me-2"></i>

                        Dashboard

                    </h2>

                    <p class="text-muted">

                        Overview of your product management system.

                    </p>

                </div>

                <a href="product_form.php"
                   class="btn btn-primary">

                    <i class="fas fa-plus me-2"></i>

                    Add New Product

                </a>

            </div>


            <!-- SUCCESS OR ERROR MESSAGE -->

            <?php showFlash(); ?>


            <!-- STATISTICS CARDS -->

            <div class="row g-4 mb-4">

                <!-- TOTAL PRODUCTS -->

                <div class="col-sm-6 col-lg-3">

                    <div class="stat-card">

                        <div class="stat-icon">

                            <i class="fas fa-box"></i>

                        </div>

                        <h6>Total Products</h6>

                        <h2><?= $totalProducts ?></h2>

                    </div>

                </div>


                <!-- TOTAL STOCK -->

                <div class="col-sm-6 col-lg-3">

                    <div class="stat-card">

                        <div class="stat-icon">

                            <i class="fas fa-warehouse"></i>

                        </div>

                        <h6>Total Stock</h6>

                        <h2><?= $totalStock ?></h2>

                    </div>

                </div>


                <!-- INVENTORY VALUE -->

                <div class="col-sm-6 col-lg-3">

                    <div class="stat-card">

                        <div class="stat-icon">

                            <i class="fas fa-money-bill-wave"></i>

                        </div>

                        <h6>Total Inventory Value</h6>

                        <h2>
                            <?= number_format($totalValue, 2) ?> RWF
                        </h2>

                    </div>

                </div>


                <!-- TOTAL CATEGORIES -->

                <div class="col-sm-6 col-lg-3">

                    <div class="stat-card">

                        <div class="stat-icon">

                            <i class="fas fa-tags"></i>

                        </div>

                        <h6>Total Categories</h6>

                        <h2><?= $totalCategories ?></h2>

                    </div>

                </div>

            </div>


            <!-- PRODUCT STATISTICS CHART -->

            <section class="chart-section">

                <div class="d-flex justify-content-between
                            align-items-center flex-wrap mb-3">

                    <div>

                        <h4>

                            <i class="fas fa-chart-bar me-2"></i>

                            Product Statistics

                        </h4>

                        <p class="text-muted mb-0">

                            Number of products available in each category.

                        </p>

                    </div>

                    <span class="badge bg-primary p-2">

                        <i class="fas fa-chart-column me-1"></i>

                        Category Analysis

                    </span>

                </div>


                <div class="chart-container">

                    <canvas id="productChart"></canvas>

                </div>

            </section>


            <!-- RECENT PRODUCTS HEADER -->

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap mb-3">

                <h4 class="fw-bold text-primary">

                    <i class="fas fa-clock me-2"></i>

                    Recent Products

                </h4>

                <a href="products.php"
                   class="btn btn-outline-primary">

                    View All Products

                </a>

            </div>


            <!-- PRODUCTS TABLE -->

            <div class="content-card">

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Image</th>

                                <th>Product Name</th>

                                <th>Category</th>

                                <th>Price</th>

                                <th>Quantity</th>

                                <th>Date Added</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php foreach ($recentProducts as $product): ?>

                            <tr>

                                <td>
                                    <?= (int) $product['id'] ?>
                                </td>

                                <td>

                                    <?php if (!empty($product['image'])): ?>

                                        <img
                                            src="uploads/<?= h($product['image']) ?>"
                                            class="product-thumb"
                                            alt="<?= h($product['product_name']) ?>"
                                        >

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No image
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="fw-semibold">

                                    <?= h($product['product_name']) ?>

                                </td>

                                <td>

                                    <span class="badge bg-info text-dark">

                                        <?= h($product['category'] ?? 'Uncategorized') ?>

                                    </span>

                                </td>

                                <td class="fw-bold text-success">

                                    <?= number_format(
                                        (float) $product['price'],
                                        2
                                    ) ?> RWF

                                </td>

                                <td>

                                    <span class="badge bg-primary">

                                        <?= (int) $product['quantity'] ?>

                                    </span>

                                </td>

                                <td>

                                    <?= h($product['created_at']) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (empty($recentProducts)): ?>

                            <tr>

                                <td colspan="7"
                                    class="text-center text-muted py-5">

                                    <i class="fas fa-box-open fa-3x mb-3"></i>

                                    <h5>No Products Available</h5>

                                    <p>
                                        Start adding products to your store.
                                    </p>

                                    <a href="product_form.php"
                                       class="btn btn-primary">

                                        <i class="fas fa-plus me-2"></i>

                                        Add Your First Product

                                    </a>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </main>

    </div>

</div>


<!-- PROFESSIONAL FOOTER -->

<footer class="main-footer">

    <div class="container-fluid">

        <div class="row g-4">

            <!-- ABOUT PLATFORM -->

            <div class="col-md-4">

                <h5>

                    <i class="fas fa-shopping-cart me-2"></i>

                    ONLINE SHOP

                </h5>

                <p>

                    Online Product Management System helps small
                    businesses manage products, categories,
                    stock and inventory efficiently.

                </p>

            </div>


            <!-- QUICK LINKS -->

            <div class="col-md-2">

                <h5>Quick Links</h5>

                <p><a href="Home.php">Dashboard</a></p>

                <p><a href="products.php">Products</a></p>

                <p><a href="product_form.php">Add Product</a></p>

                <p><a href="index.php">Online Store</a></p>

            </div>


            <!-- PLATFORM -->

            <div class="col-md-3">

                <h5>Platform</h5>

                <p>Product Management</p>

                <p>Inventory Management</p>

                <p>Category Management</p>

                <p>Stock Monitoring</p>

            </div>


            <!-- CONTACT INFORMATION -->

            <div class="col-md-3">

                <h5>Contact Information</h5>

                <!-- EMAIL -->

                <p>

                    <i class="fas fa-envelope me-2"></i>

                    <a href="mailto:info@onlineshop.com">
                        info@onlineshop.com
                    </a>

                </p>


                <!-- WHATSAPP PHONE NUMBER -->

                <p>

                    <a class="whatsapp-link"
                       href="<?= h($whatsappLink) ?>"
                       target="_blank"
                       rel="noopener noreferrer">

                        <i class="fab fa-whatsapp"></i>

                        +250 782 447 051

                    </a>

                </p>


                <!-- AUTOMATIC WHATSAPP MESSAGE -->

                <p>

                    <a class="whatsapp-link"
                       href="<?= h($whatsappLink) ?>"
                       target="_blank"
                       rel="noopener noreferrer">

                        <i class="fab fa-whatsapp"></i>

                        Chat with us on WhatsApp

                    </a>

                </p>


                <!-- LOCATION -->

                <p>

                    <i class="fas fa-map-marker-alt me-2"></i>

                    Rwanda

                </p>

            </div>

        </div>


        <!-- COPYRIGHT -->

        <div class="footer-bottom">

            <p class="mb-1">

                &copy; <?= date('Y') ?> Online Product Management System.

                All Rights Reserved.

            </p>

            <p class="mb-0">

                Designed for Small Business Product Management.

            </p>

        </div>

    </div>

</footer>


<!-- FLOATING WHATSAPP BUTTON -->

<a href="<?= h($whatsappLink) ?>"
   class="whatsapp-float"
   target="_blank"
   rel="noopener noreferrer"
   title="Chat with us on WhatsApp"
   aria-label="Chat with us on WhatsApp">

    <i class="fab fa-whatsapp"></i>

</a>


<!-- CHART JAVASCRIPT -->

<script>

// Get category names from PHP
const categoryLabels = <?= json_encode(
    $categoryLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

// Get product totals from PHP
const productTotals = <?= json_encode(
    $productTotals,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;


// Create product chart
const ctx = document.getElementById('productChart');

new Chart(ctx, {

    type: 'bar',

    data: {

        labels: categoryLabels,

        datasets: [{

            label: 'Number of Products',

            data: productTotals,

            backgroundColor: '#0875f9',

            borderRadius: 7,

            barThickness: 45

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {

            legend: {

                display: true,

                position: 'top'

            },

            tooltip: {

                enabled: true

            }

        },

        scales: {

            y: {

                beginAtZero: true,

                ticks: {

                    precision: 0

                },

                title: {

                    display: true,

                    text: 'Number of Products'

                }

            },

            x: {

                title: {

                    display: true,

                    text: 'Product Categories'

                }

            }

        }

    }

});

</script>


<!-- BOOTSTRAP JAVASCRIPT -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
