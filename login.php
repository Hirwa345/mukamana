
<?php
require_once __DIR__ . '/config.php';

// Redirect already logged-in accounts.
if (!empty($_SESSION['admin_id'])) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $password === ''
    ) {

        $error = 'Enter a valid email address and password.';

    } else {

        // Find account by email.
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password, role
             FROM admins
             WHERE email = ?
             LIMIT 1'
        );

        $stmt->execute([$email]);

        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify password.
        if (
            $admin &&
            password_verify($password, $admin['password'])
        ) {

            // Regenerate session ID for security.
            session_regenerate_id(true);

            // Store account information.
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['role'] = $admin['role'];

            // Redirect according to account role.
            if ($admin['role'] === 'administrator') {

                redirect('Home.php');

            } elseif ($admin['role'] === 'user') {

                redirect('index.php');

            } else {

                // Reject unknown account roles.
                session_unset();
                session_destroy();

                $error = 'Invalid account role. Contact the administrator.';
            }

        } else {

            $error = 'Invalid email address or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Online Product Management</title>

    <!-- BOOTSTRAP CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FONT AWESOME -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #101d35, #243b55);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px 15px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 440px;
        }

        .brand {
            text-align: center;
            color: white;
            margin-bottom: 25px;
        }

        .brand-icon {
            width: 68px;
            height: 68px;
            background: #c6a45c;
            color: #14243c;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            font-size: 28px;
            margin: 0 auto 15px;
        }

        .brand h2 {
            font-size: 23px;
            font-weight: 700;
            letter-spacing: .5px;
        }

        .brand p {
            color: #c5cfdd;
            font-size: 14px;
            margin-top: 8px;
        }

        .login-card {
            background: #fff;
            padding: 40px 35px;
            border-radius: 16px;
            border-top: 5px solid #c6a45c;
            box-shadow: 0 20px 55px rgba(0,0,0,.25);
        }

        .login-heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-heading h3 {
            color: #182b45;
            font-weight: 700;
            font-size: 26px;
        }

        .login-heading p {
            color: #7c8795;
            font-size: 14px;
            margin-top: 8px;
        }

        .form-label {
            color: #26374d;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .input-group {
            margin-bottom: 22px;
        }

        .input-group-text {
            background: #f4f6f9;
            border: 1px solid #dce2e9;
            color: #a18448;
            min-width: 48px;
            justify-content: center;
        }

        .form-control {
            height: 49px;
            border: 1px solid #dce2e9;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #c6a45c;
            box-shadow: 0 0 0 3px rgba(198,164,92,.15);
        }

        .login-btn {
            width: 100%;
            height: 50px;
            background: #182b45;
            color: white;
            border: none;
            border-radius: 7px;
            font-weight: 600;
            font-size: 15px;
            transition: .3s;
            margin-top: 8px;
        }

        .login-btn:hover {
            background: #c6a45c;
            color: #182b45;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            color: #687487;
            font-size: 14px;
        }

        .register-link a,
        .store-link a {
            color: #a18448;
            font-weight: 700;
            text-decoration: none;
        }

        .register-link a:hover,
        .store-link a:hover {
            text-decoration: underline;
        }

        .store-link {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }

        .footer-text {
            text-align: center;
            color: #bdc8d7;
            font-size: 12px;
            margin-top: 23px;
        }

        @media (max-width: 480px) {

            .login-card {
                padding: 28px 20px;
            }

            .brand h2 {
                font-size: 19px;
            }
        }

    </style>

</head>

<body>

<div class="login-wrapper">

    <!-- BRAND -->

    <div class="brand">

        <div class="brand-icon">
            <i class="fas fa-store"></i>
        </div>

        <h2>ONLINE PRODUCT MANAGEMENT</h2>

        <p>Professional product management system</p>

    </div>


    <!-- LOGIN CARD -->

    <div class="login-card">

        <div class="login-heading">

            <h3>Account Login</h3>

            <p>Sign in to access your account</p>

        </div>


        <!-- FLASH MESSAGE -->

        <?php showFlash(); ?>


        <!-- ERROR MESSAGE -->

        <?php if ($error): ?>

            <div class="alert alert-danger">

                <?= h($error) ?>

            </div>

        <?php endif; ?>


        <!-- LOGIN FORM -->

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h(csrfToken()) ?>"
            >


            <!-- EMAIL -->

            <label class="form-label">
                Email Address
            </label>

            <div class="input-group">

                <span class="input-group-text">
                    <i class="fas fa-envelope"></i>
                </span>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    placeholder="Enter your email address"
                    value="<?= h($email) ?>"
                    required
                >

            </div>


            <!-- PASSWORD -->

            <label class="form-label">
                Password
            </label>

            <div class="input-group">

                <span class="input-group-text">
                    <i class="fas fa-lock"></i>
                </span>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Enter your password"
                    required
                >

            </div>


            <!-- LOGIN BUTTON -->

            <button type="submit" class="login-btn">

                <i class="fas fa-sign-in-alt me-2"></i>

                Login to Store

            </button>

        </form>


        <!-- REGISTER LINK -->

        <div class="register-link">

            Don't have an account?

            <a href="register.php">
                Register Here
            </a>

        </div>


        <!-- STORE LINK -->

        <div class="store-link">

            <a href="index.php">

                <i class="fas fa-arrow-left me-1"></i>

                Back to Store

            </a>

        </div>

    </div>


    <!-- FOOTER -->

    <div class="footer-text">

        &copy; <?= date('Y') ?> Online Product Management.
        All Rights Reserved.

    </div>

</div>

</body>

</html>
