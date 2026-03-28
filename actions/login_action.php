<?php
$baseUrl = '/land-verification-system';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirectWithMessage(string $path, string $type, string $message): void
{
    global $baseUrl;
    header('Location: ' . $baseUrl . '/' . $path . '?' . $type . '=' . urlencode($message));
    exit;
}

function getDbConnection(): ?mysqli
{
    require __DIR__ . '/../config/db.php';

    if (isset($conn) && $conn instanceof mysqli) {
        return $conn;
    }

    if (isset($mysqli) && $mysqli instanceof mysqli) {
        return $mysqli;
    }

    // Fallback for common XAMPP defaults if db.php does not expose a mysqli instance.
    $host = defined('DB_HOST') ? DB_HOST : 'localhost';
    $user = defined('DB_USER') ? DB_USER : 'root';
    $pass = defined('DB_PASS') ? DB_PASS : '';
    $name = defined('DB_NAME') ? DB_NAME : 'land_verification_system';

    $fallbackConnection = @new mysqli($host, $user, $pass, $name);
    if ($fallbackConnection->connect_error) {
        return null;
    }

    return $fallbackConnection;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithMessage('login.php', 'error', 'Invalid request method.');
}

$connection = getDbConnection();
if (!$connection) {
    redirectWithMessage('login.php', 'error', 'Database connection error.');
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    redirectWithMessage('login.php', 'error', 'Please enter email and password.');
}

$stmt = $connection->prepare('SELECT id, full_name, password, role FROM users WHERE email = ? LIMIT 1');
if (!$stmt) {
    redirectWithMessage('login.php', 'error', 'Login failed. Please try again.');
}

$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows !== 1) {
    $stmt->close();
    redirectWithMessage('login.php', 'error', 'Invalid email or password.');
}

$stmt->bind_result($userId, $fullName, $hashedPassword, $role);
$stmt->fetch();
$stmt->close();

if (!password_verify($password, $hashedPassword)) {
    redirectWithMessage('login.php', 'error', 'Invalid email or password.');
}

$_SESSION['user_id'] = $userId;
$_SESSION['full_name'] = $fullName;
$_SESSION['role'] = $role;

if ($role === 'admin') {
    header('Location: ' . $baseUrl . '/admin/dashboard.php');
    exit;
}

header('Location: ' . $baseUrl . '/buyer/dashboard.php');
exit;
