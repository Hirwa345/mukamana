<?php
declare(strict_types=1);

// Database configuration
$host = 'localhost';
$dbname = 'online_product_management';
$dbuser = 'root';
$dbpass = '';



try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check your database settings.');
}

/*
|--------------------------------------------------------------------------
| SESSION SECURITY
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_start();
}

/*
|--------------------------------------------------------------------------
| GENERAL HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function h(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['admin_id'])
        && is_numeric($_SESSION['admin_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('Please login to continue.', 'warning');
        redirect('login.php');
    }
}

function guestOnly(): void
{
    if (isLoggedIn()) {
        redirect('index.php');
    }
}

/*
|--------------------------------------------------------------------------
| CSRF SECURITY
|--------------------------------------------------------------------------
*/

function csrfToken(): string
{
    if (
        !isset($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' .
        h(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token)
        || !hash_equals(csrfToken(), $token)
    ) {
        http_response_code(403);
        exit('Invalid security token. Refresh and try again.');
    }
}

/*
|--------------------------------------------------------------------------
| FLASH MESSAGES
|--------------------------------------------------------------------------
*/

function setFlash(
    string $message,
    string $type = 'success'
): void {
    $allowedTypes = [
        'success',
        'danger',
        'warning',
        'info'
    ];

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function showFlash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];

    echo '<div class="alert alert-' .
        h($flash['type']) .
        ' alert-dismissible fade show" role="alert">';

    echo h($flash['message']);

    echo '<button type="button" class="btn-close" ' .
        'data-bs-dismiss="alert" aria-label="Close"></button>';

    echo '</div>';

    unset($_SESSION['flash']);
}

/*
|--------------------------------------------------------------------------
| IMAGE UPLOAD CONFIGURATION
|--------------------------------------------------------------------------
*/

function uploadProductImage(array $file): ?string
{
    if (
        !isset($file['error'])
        || $file['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(
            'Image upload failed. Please try again.'
        );
    }

    if (
        !isset($file['tmp_name'], $file['size'])
        || !is_uploaded_file($file['tmp_name'])
    ) {
        throw new RuntimeException('Invalid image upload.');
    }

    // Maximum image size: 5MB
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException(
            'Maximum image size is 5MB.'
        );
    }

    if ($file['size'] <= 0) {
        throw new RuntimeException('Empty image file.');
    }

    // Verify actual image MIME type
    $imageInfo = @getimagesize($file['tmp_name']);

    if ($imageInfo === false) {
        throw new RuntimeException('Uploaded file is not a valid image.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (
        !isset($allowed[$mime])
        || $imageInfo['mime'] !== $mime
    ) {
        throw new RuntimeException(
            'Only JPG, PNG and WEBP images are allowed.'
        );
    }

    // Create uploads directory if missing
    $folder = __DIR__ . '/uploads/';

    if (
        !is_dir($folder)
        && !mkdir($folder, 0755, true)
        && !is_dir($folder)
    ) {
        throw new RuntimeException(
            'Cannot create uploads directory.'
        );
    }

    if (!is_writable($folder)) {
        throw new RuntimeException(
            'Uploads directory is not writable.'
        );
    }

    // Generate a random filename
    $filename = bin2hex(random_bytes(16)) .
        '.' . $allowed[$mime];

    $destination = $folder . $filename;

    if (!move_uploaded_file(
        $file['tmp_name'],
        $destination
    )) {
        throw new RuntimeException(
            'Unable to save uploaded image.'
        );
    }

    return $filename;
}

/*
|--------------------------------------------------------------------------
| DELETE PRODUCT IMAGE
|--------------------------------------------------------------------------
*/

function deleteProductImage(?string $filename): void
{
    if (
        $filename === null
        || $filename === ''
        || basename($filename) !== $filename
        || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/i', $filename)
    ) {
        return;
    }

    $path = __DIR__ . '/uploads/' . $filename;

    if (is_file($path)) {
        if (!unlink($path)) {
            error_log('Unable to delete product image: ' . $filename);
        }
    }
}

/*
|--------------------------------------------------------------------------
| DISPLAY PRODUCT IMAGE
|--------------------------------------------------------------------------
*/
if (!function_exists('productImage')) {
    function productImage($image) {
        $image = basename((string)$image);

        if (
            $image !== '' &&
            is_file(__DIR__ . '/uploads/' . $image)
        ) {
            return 'uploads/' . rawurlencode($image);
        }

        return '';
    }
}

/*
|--------------------------------------------------------------------------
| PRODUCT CATEGORY LIST
|--------------------------------------------------------------------------
*/

if (!defined('CATEGORIES')) {
    define('CATEGORIES', [
        'Electronics',
        'Clothing',
        'Food',
        'Furniture',
        'Books',
        'Sports',
        'Beauty',
        'Other'
    ]);
}

/*
|--------------------------------------------------------------------------
| VALIDATE PRODUCT CATEGORY
|--------------------------------------------------------------------------
*/

function validCategory(string $category): bool
{
    return in_array($category, CATEGORIES, true);
}

/*
|--------------------------------------------------------------------------
| ADMIN SESSION
|--------------------------------------------------------------------------
*/

function loginAdmin(array $admin): void
{
    session_regenerate_id(true);

    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_name'] = $admin['full_name'];
    $_SESSION['admin_username'] = $admin['username'];
}

function logoutAdmin(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]
        );
    }

    session_destroy();
}
