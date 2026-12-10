
<?php
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$error = '';
$full_name = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $username === '') {
        $error = 'Full name and username are required.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $error = 'Username must contain 3-50 letters, numbers or underscores.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id FROM admins WHERE username = ? OR email = ?'
        );
        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            $error = 'Username or email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO admins
                (full_name, username, email, password)
                VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $full_name,
                $username,
                $email,
                $hash
            ]);

            setFlash('Registration successful. Please log in.');
            redirect('login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Registration | Online Product Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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
            padding: 35px 15px;
        }

        .register-wrapper {
            width: 100%;
            max-width: 490px;
        }

        .brand {
            text-align: center;
            color: white;
            margin-bottom: 25px;
        }

        .brand-icon {
            width: 65px;
            height: 65px;
            background: #c6a45c;
            color: #14243c;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            font-size: 27px;
            margin: 0 auto 15px;
        }

        .brand h2 {
            font-size: 25px;
            font-weight: 700;
            letter-spacing: .5px;
        }

        .brand p {
            color: #c5cfdd;
            font-size: 14px;
            margin-top: 7px;
        }

        .register-card {
            background: #ffffff;
            padding: 38px;
            border-radius: 16px;
            box-shadow: 0 20px 55px rgba(0,0,0,.25);
            border-top: 5px solid #c6a45c;
        }

        .card-heading {
            text-align: center;
            margin-bottom: 27px;
        }

        .card-heading h3 {
            color: #182b45;
            font-size: 25px;
            font-weight: 700;
        }

        .card-heading p {
            color: #7c8795;
            font-size: 14px;
            margin-top: 7px;
        }

        .form-label {
            color: #26374d;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .input-group {
            margin-bottom: 19px;
        }

        .input-group-text {
            background: #f4f6f9;
            border: 1px solid #dce2e9;
            color: #a18448;
            min-width: 45px;
            justify-content: center;
        }

        .form-control {
            height: 48px;
            border: 1px solid #dce2e9;
            font-size: 14px;
            background: #fff;
        }

        .form-control:focus {
            border-color: #c6a45c;
            box-shadow: 0 0 0 3px rgba(198,164,92,.15);
        }

        .register-btn {
            width: 100%;
            height: 49px;
            border: none;
            border-radius: 7px;
            background: #182b45;
            color: white;
            font-weight: 600;
            font-size: 15px;
            transition: .3s;
            margin-top: 5px;
        }

        .register-btn:hover {
            background: #c6a45c;
            color: #182b45;
        }

        .login-link {
            text-align: center;
            margin-top: 23px;
            color: #687487;
            font-size: 14px;
        }

        .login-link a {
            color: #a18448;
            font-weight: 700;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .footer-text {
            text-align: center;
            color: #bdc8d7;
            font-size: 12px;
            margin-top: 23px;
        }

        @media (max-width: 500px) {
            .register-card {
                padding: 25px 20px;
            }

            .brand h2 {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

<div class="register-wrapper">

    <div class="brand">
        <div class="brand-icon">
            <i class="fas fa-store"></i>
        </div>

        <h2>ONLINE PRODUCT MANAGEMENT</h2>
        <p>Professional product management system</p>
    </div>

    <div class="register-card">

        <div class="card-heading">
            <h3>Create Admin Account</h3>
            <p>Register to manage your products</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= h(csrfToken()) ?>">

            <label class="form-label">Full Name</label>
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-user"></i>
                </span>
                <input type="text" name="full_name"
                       class="form-control"
                       placeholder="Enter your full name"
                       value="<?= h($full_name) ?>" required>
            </div>

            <label class="form-label">Username</label>
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-user-tag"></i>
                </span>
                <input type="text" name="username"
                       class="form-control"
                       placeholder="Choose a username"
                       value="<?= h($username) ?>" required>
            </div>

            <label class="form-label">Email Address</label>
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-envelope"></i>
                </span>
                <input type="email" name="email"
                       class="form-control"
                       placeholder="Enter your email"
                       value="<?= h($email) ?>" required>
            </div>

            <label class="form-label">Password</label>
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-lock"></i>
                </span>
                <input type="password" name="password"
                       class="form-control"
                       placeholder="Minimum 8 characters"
                       minlength="8" required>
            </div>

            <label class="form-label">Confirm Password</label>
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-shield-alt"></i>
                </span>
                <input type="password" name="confirm_password"
                       class="form-control"
                       placeholder="Confirm your password"
                       required>
            </div>

            <button type="submit" class="register-btn">
                <i class="fas fa-user-plus me-2"></i>
                Create Account
            </button>

        </form>

        <div class="login-link">
            Already have an account?
            <a href="login.php">Login Here</a>
        </div>

    </div>

    <div class="footer-text">
        &copy; <?= date('Y') ?> Online Product Management.
        All Rights Reserved.
    </div>

</div>

</body>
</html>
