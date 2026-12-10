
<?php
// =====================================================
// ONLINE PRODUCT MANAGEMENT SYSTEM
// ADMINISTRATOR AND USER MANAGEMENT
// =====================================================

require_once __DIR__ . '/config.php';

requireLogin();

// Only administrators can access this page.
if (($_SESSION['role'] ?? '') !== 'administrator') {
    header('Location: Home.php');
    exit();
}

$message = '';
$messageType = '';


// =====================================================
// REGISTER NEW ADMINISTRATOR OR USER
// =====================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'add'
) {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    if (
        $full_name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $message = 'Please enter a valid name and email address.';
        $messageType = 'danger';

    } elseif (strlen($password) < 6) {

        $message = 'Password must contain at least 6 characters.';
        $messageType = 'danger';

    } elseif (
        !in_array($role, ['administrator', 'user'], true)
    ) {

        $message = 'Please select a valid account role.';
        $messageType = 'danger';

    } else {

        try {

            // Check whether email already exists.
            $check = $pdo->prepare(
                "SELECT id FROM admins WHERE email = ?"
            );

            $check->execute([$email]);

            if ($check->fetch()) {

                $message = 'This email is already registered.';
                $messageType = 'danger';

            } else {

                // Securely hash password.
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert new account.
                $stmt = $pdo->prepare(
                    "INSERT INTO admins
                    (full_name, email, password, role)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $hashedPassword,
                    $role
                ]);

                $message = 'Account registered successfully!';
                $messageType = 'success';
            }

        } catch (PDOException $e) {

            $message = 'Unable to register account.';
            $messageType = 'danger';
        }
    }
}


// =====================================================
// DELETE ADMINISTRATOR OR USER
// =====================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'delete'
) {

    $adminId = filter_var(
        $_POST['admin_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $currentAdminId = (int)($_SESSION['admin_id'] ?? 0);

    if (!$adminId || $adminId === $currentAdminId) {

        $message = 'Invalid request. You cannot delete your own account.';
        $messageType = 'danger';

    } else {

        try {

            // Find account before deleting.
            $check = $pdo->prepare(
                "SELECT id, role FROM admins WHERE id = ?"
            );

            $check->execute([$adminId]);

            $account = $check->fetch(PDO::FETCH_ASSOC);

            if (!$account) {

                $message = 'Account not found.';
                $messageType = 'danger';

            } else {

                // Do not delete the last administrator.
                if ($account['role'] === 'administrator') {

                    $countAdmins = (int)$pdo->query(
                        "SELECT COUNT(*) FROM admins
                         WHERE role = 'administrator'"
                    )->fetchColumn();

                    if ($countAdmins <= 1) {

                        $message = 'You cannot delete the last administrator.';
                        $messageType = 'danger';

                    } else {

                        $delete = $pdo->prepare(
                            "DELETE FROM admins WHERE id = ?"
                        );

                        $delete->execute([$adminId]);

                        $message = 'Administrator deleted successfully.';
                        $messageType = 'success';
                    }

                } else {

                    $delete = $pdo->prepare(
                        "DELETE FROM admins WHERE id = ?"
                    );

                    $delete->execute([$adminId]);

                    $message = 'User deleted successfully.';
                    $messageType = 'success';
                }
            }

        } catch (PDOException $e) {

            $message = 'Unable to delete account.';
            $messageType = 'danger';
        }
    }
}


// =====================================================
// SEARCH ADMINISTRATORS AND USERS
// =====================================================

$search = trim($_GET['search'] ?? '');

$sql = "SELECT id, full_name, email, role FROM admins";

$params = [];

if ($search !== '') {

    $sql .= " WHERE full_name LIKE ? OR email LIKE ?";

    $params = [
        "%$search%",
        "%$search%"
    ];
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// ACCOUNT STATISTICS
// =====================================================

$totalAdmins = (int)$pdo->query(
    "SELECT COUNT(*) FROM admins"
)->fetchColumn();

$totalAdministrators = (int)$pdo->query(
    "SELECT COUNT(*) FROM admins
     WHERE role = 'administrator'"
)->fetchColumn();

$totalUsers = (int)$pdo->query(
    "SELECT COUNT(*) FROM admins
     WHERE role = 'user'"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        Admin Management | Online Product Management
    </title>

    <!-- BOOTSTRAP CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FONT AWESOME -->

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
          rel="stylesheet">


    <style>

        * {
            box-sizing: border-box;
        }

        body {
            background: #f1f5fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #172554;
        }

        /* NAVBAR */

        .navbar {
            background: linear-gradient(110deg, #0866e8, #123778);
            min-height: 75px;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 22px;
        }

        /* SIDEBAR */

        .sidebar {
            background: #102b50;
            min-height: calc(100vh - 75px);
            padding: 25px 15px;
        }

        .sidebar h5 {
            color: white;
            font-weight: 800;
            margin-bottom: 25px;
        }

        .sidebar a {
            display: block;
            color: #e5efff;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 9px;
            font-weight: 600;
            transition: .3s;
        }

        .sidebar a i {
            width: 28px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #0875f9;
            color: white;
        }

        /* MAIN CONTENT */

        .main-content {
            padding: 30px;
        }

        .page-title {
            font-weight: 800;
            color: #123778;
        }

        /* STATISTICS */

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
            border-left: 5px solid #0875f9;
            height: 100%;
        }

        .stat-card i {
            font-size: 30px;
            color: #0875f9;
            margin-bottom: 15px;
        }

        .stat-card h2 {
            font-weight: 800;
            color: #123778;
        }

        /* CONTENT CARD */

        .content-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
        }

        /* FORMS */

        .form-control {
            min-height: 48px;
            border-radius: 9px;
        }

        .form-control:focus {
            border-color: #0875f9;
            box-shadow: 0 0 0 3px rgba(8,117,249,.12);
        }

        .btn-primary {
            background: #0875f9;
            border: none;
            border-radius: 8px;
            padding: 11px 20px;
            font-weight: 600;
        }

        /* TABLE */

        .table thead th {
            background: #edf4ff;
            color: #123778;
            padding: 15px;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
        }

        /* AVATAR */

        .admin-avatar {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e0edff;
            color: #0866e8;
            font-weight: 800;
            margin-right: 10px;
        }

        /* MOBILE */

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

            .content-card {
                padding: 15px;
            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     NAVBAR
===================================================== -->

<nav class="navbar navbar-dark px-4">

    <a href="Home.php" class="navbar-brand text-white">

        <i class="fas fa-shopping-cart me-2"></i>

        Online Product Management

    </a>

    <a href="logout.php" class="btn btn-outline-light">

        <i class="fas fa-sign-out-alt me-2"></i>

        Logout

    </a>

</nav>



<div class="container-fluid">

    <div class="row">


        <!-- =====================================================
             SIDEBAR
        ====================================================== -->

        <aside class="col-md-2 sidebar">

            <h5>

                <i class="fas fa-user-shield me-2"></i>

                ADMIN PANEL

            </h5>


            <a href="Home.php">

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


            <a href="admin.php" class="active">

                <i class="fas fa-users-cog"></i>

                Manage Accounts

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



        <!-- =====================================================
             MAIN CONTENT
        ====================================================== -->

        <main class="col-md-10 main-content">


            <!-- PAGE HEADER -->

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap mb-4">

                <div>

                    <h2 class="page-title">

                        <i class="fas fa-users-cog me-2"></i>

                        Admin Management

                    </h2>

                    <p class="text-muted">

                        Manage administrator accounts and user access.

                    </p>

                </div>

            </div>



            <!-- =====================================================
                 ALERT MESSAGE
            ====================================================== -->

            <?php if ($message !== ''): ?>

                <div class="alert alert-<?= h($messageType) ?>
                            alert-dismissible fade show">

                    <?= h($message) ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                    </button>

                </div>

            <?php endif; ?>



            <!-- =====================================================
                 STATISTICS
            ====================================================== -->

            <div class="row g-4 mb-4">


                <div class="col-md-4">

                    <div class="stat-card">

                        <i class="fas fa-users"></i>

                        <h6 class="text-muted">
                            Total Accounts
                        </h6>

                        <h2><?= $totalAdmins ?></h2>

                    </div>

                </div>



                <div class="col-md-4">

                    <div class="stat-card">

                        <i class="fas fa-user-shield"></i>

                        <h6 class="text-muted">
                            Total Administrators
                        </h6>

                        <h2><?= $totalAdministrators ?></h2>

                    </div>

                </div>



                <div class="col-md-4">

                    <div class="stat-card">

                        <i class="fas fa-user"></i>

                        <h6 class="text-muted">
                            Total Users
                        </h6>

                        <h2><?= $totalUsers ?></h2>

                    </div>

                </div>


            </div>



            <!-- =====================================================
                 REGISTER NEW ACCOUNT
            ====================================================== -->

            <div class="content-card mb-4">


                <h4 class="fw-bold text-primary mb-4">

                    <i class="fas fa-user-plus me-2"></i>

                    Register New Account

                </h4>



                <form method="POST" action="">


                    <input type="hidden"
                           name="action"
                           value="add">



                    <div class="row">


                        <!-- FULL NAME -->

                        <div class="col-md-3 mb-3">

                            <label class="form-label fw-bold">

                                Full Name

                            </label>

                            <input type="text"
                                   name="full_name"
                                   class="form-control"
                                   placeholder="Enter full name"
                                   maxlength="100"
                                   required>

                        </div>



                        <!-- EMAIL -->

                        <div class="col-md-3 mb-3">

                            <label class="form-label fw-bold">

                                Email Address

                            </label>

                            <input type="email"
                                   name="email"
                                   class="form-control"
                                   placeholder="Enter email address"
                                   maxlength="150"
                                   required>

                        </div>



                        <!-- PASSWORD -->

                        <div class="col-md-3 mb-3">

                            <label class="form-label fw-bold">

                                Password

                            </label>

                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   placeholder="Minimum 6 characters"
                                   minlength="6"
                                   required>

                        </div>



                        <!-- ACCOUNT ROLE -->

                        <div class="col-md-3 mb-3">

                            <label class="form-label fw-bold">

                                Account Role

                            </label>


                            <select name="role"
                                    class="form-control"
                                    required>

                                <option value="user">

                                    User

                                </option>


                                <option value="administrator">

                                    Administrator

                                </option>

                            </select>

                        </div>


                    </div>



                    <button type="submit"
                            class="btn btn-primary">

                        <i class="fas fa-user-plus me-2"></i>

                        Register Account

                    </button>


                </form>

            </div>




            <!-- =====================================================
                 REGISTERED ACCOUNTS TABLE
            ====================================================== -->

            <div class="content-card">


                <!-- TABLE HEADER -->

                <div class="d-flex justify-content-between
                            align-items-center flex-wrap mb-4">


                    <h4 class="fw-bold text-primary">

                        <i class="fas fa-users me-2"></i>

                        Registered Accounts

                    </h4>



                    <!-- SEARCH -->

                    <form method="GET"
                          class="d-flex gap-2">

                        <input type="search"
                               name="search"
                               class="form-control"
                               placeholder="Search account..."
                               value="<?= h($search) ?>">


                        <button class="btn btn-primary"
                                type="submit">

                            <i class="fas fa-search"></i>

                        </button>


                    </form>


                </div>



                <!-- TABLE -->

                <div class="table-responsive">


                    <table class="table table-hover align-middle">


                        <!-- TABLE HEAD -->

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Administrator</th>

                                <th>Email Address</th>

                                <th>Status</th>

                                <th>Role</th>

                                <th>Action</th>

                            </tr>

                        </thead>



                        <!-- TABLE BODY -->

                        <tbody>


                        <?php foreach ($admins as $admin): ?>


                            <tr>


                                <!-- ID -->

                                <td>

                                    <?= (int)$admin['id'] ?>

                                </td>



                                <!-- NAME -->

                                <td>


                                    <span class="admin-avatar">

                                        <?= strtoupper(
                                            substr($admin['full_name'], 0, 1)
                                        ) ?>

                                    </span>


                                    <strong>

                                        <?= h($admin['full_name']) ?>

                                    </strong>


                                </td>



                                <!-- EMAIL -->

                                <td>

                                    <?= h($admin['email']) ?>

                                </td>



                                <!-- STATUS -->

                                <td>

                                    <span class="badge bg-success">

                                        Active

                                    </span>

                                </td>



                                <!-- ROLE -->

                                <td>


                                    <?php if (
                                        $admin['role'] === 'administrator'
                                    ): ?>


                                        <span class="badge bg-primary">

                                            Administrator

                                        </span>


                                    <?php else: ?>


                                        <span class="badge bg-secondary">

                                            User

                                        </span>


                                    <?php endif; ?>


                                </td>



                                <!-- ACTION -->

                                <td>


                                    <?php if (
                                        (int)$admin['id'] !==
                                        (int)($_SESSION['admin_id'] ?? 0)
                                    ): ?>


                                        <form method="POST"
                                              onsubmit="return confirm('Are you sure you want to delete this account?');"
                                              class="d-inline">


                                            <input type="hidden"
                                                   name="action"
                                                   value="delete">


                                            <input type="hidden"
                                                   name="admin_id"
                                                   value="<?= (int)$admin['id'] ?>">


                                            <button type="submit"
                                                    class="btn btn-sm btn-danger">


                                                <i class="fas fa-trash"></i>

                                                Delete


                                            </button>


                                        </form>


                                    <?php else: ?>


                                        <span class="badge bg-primary">

                                            Current Account

                                        </span>


                                    <?php endif; ?>


                                </td>


                            </tr>


                        <?php endforeach; ?>



                        <!-- EMPTY TABLE -->

                        <?php if (empty($admins)): ?>


                            <tr>


                                <td colspan="6"
                                    class="text-center text-muted py-4">


                                    <i class="fas fa-users fa-3x mb-3"></i>


                                    <h5>

                                        No Accounts Found

                                    </h5>


                                    <p>

                                        Register a new account to get started.

                                    </p>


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



<!-- =====================================================
     BOOTSTRAP JAVASCRIPT
===================================================== -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


</body>

</html>
