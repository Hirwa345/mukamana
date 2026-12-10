
<?php
require_once __DIR__ . '/config.php';

// Fetch categories from database
try {
    $stmt = $pdo->query(
        "SELECT * FROM categories ORDER BY id DESC"
    );

    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: Please check your categories table and column names.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Product Categories | Online Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body {
            background: #f5f7fc;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #172554;
        }

        /* Navigation */
        .navbar {
            background: #102c50;
            padding: 17px 5%;
        }

        .navbar-brand {
            color: white !important;
            font-size: 24px;
            font-weight: bold;
        }

        .navbar .nav-link {
            color: white !important;
            margin-left: 20px;
        }

        .navbar .nav-link:hover {
            color: #93c5fd !important;
        }

        /* Main section */
        .categories-section {
            padding: 65px 5%;
            min-height: 80vh;
        }

        .section-heading {
            text-align: center;
            margin-bottom: 50px;
        }

        .heading-icon {
            background: #123d78;
            color: white;
            padding: 15px 22px;
            display: inline-block;
            border-radius: 12px;
            font-size: 25px;
            margin-bottom: 15px;
        }

        .section-heading h1 {
            font-family: Georgia, serif;
            font-size: 42px;
            font-weight: bold;
            color: #123575;
        }

        .section-heading p {
            color: #64748b;
            font-size: 17px;
        }

        /* Category card */
        .category-card {
            background: white;
            border-radius: 16px;
            padding: 30px 20px;
            text-align: center;
            height: 100%;
            border: 1px solid #e2e8f0;
            border-top: 5px solid #1649a0;
            box-shadow: 0 8px 25px rgba(0,0,0,.08);
            transition: .3s;
        }

        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,.14);
        }

        .category-icon {
            background: #eff6ff;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px;
            font-size: 60px;
        }

        .category-card h3 {
            font-family: Georgia, serif;
            font-weight: bold;
            font-size: 24px;
            margin-bottom: 25px;
        }

        .view-btn {
            display: inline-block;
            background: #0759d5;
            color: white;
            padding: 13px 23px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: .3s;
        }

        .view-btn:hover {
            background: #102c50;
            color: white;
        }

        .empty-message {
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
        }

        footer {
            background: #102c50;
            color: white;
            padding: 22px;
            text-align: center;
        }

        @media(max-width: 768px) {
            .section-heading h1 {
                font-size: 30px;
            }

            .categories-section {
                padding: 40px 5%;
            }
        }
    </style>
</head>

<body>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">

        <a class="navbar-brand" href="index.php">
            <i class="fas fa-store"></i>
            My Online Shop
        </a>

        <button class="navbar-toggler bg-light" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="products.php">Products</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="categories.php">Categories</a>
                </li>

            </ul>

        </div>
    </div>
</nav>

<!-- Categories -->
<section class="categories-section">

    <div class="container-fluid">

        <div class="section-heading">

            <div class="heading-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>

            <h1>Explore Our Categories</h1>

            <p>
                Find your favorite products from our wide range of categories.
            </p>

        </div>

        <div class="row g-4">

            <?php if (count($categories) > 0): ?>

                <?php foreach ($categories as $category): ?>

                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">

                        <div class="category-card">

                            <div class="category-icon">
                                <?= htmlspecialchars($category['icon'] ?? '📦') ?>
                            </div>

                            <h3>
                                <?= htmlspecialchars($category['category_name']) ?>
                            </h3>

                            <a href="products.php?category_id=<?= (int)$category['id'] ?>"
                               class="view-btn">

                                <i class="fas fa-shopping-cart"></i>
                                View Products
                                <i class="fas fa-arrow-right ms-2"></i>

                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="empty-message">
                        <i class="fas fa-box-open fa-3x mb-3 text-secondary"></i>
                        <h4>No Categories Found</h4>
                        <p>Please add categories to your database.</p>
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- Footer -->
<footer>
    &copy; <?= date('Y') ?> My Online Shop. All Rights Reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
