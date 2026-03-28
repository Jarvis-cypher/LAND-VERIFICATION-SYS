<?php
$baseUrl = '/land-verification-system';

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
    redirectWithMessage('register.php', 'error', 'Invalid request method.');
}

$connection = getDbConnection();
if (!$connection) {
    redirectWithMessage('register.php', 'error', 'Database connection error.');
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($fullName === '' || $email === '' || $phone === '' || $password === '' || $confirmPassword === '') {
    redirectWithMessage('register.php', 'error', 'Please fill in all fields.');
}

if ($password !== $confirmPassword) {
    redirectWithMessage('register.php', 'error', 'Passwords do not match.');
}

$checkStmt = $connection->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
if (!$checkStmt) {
    redirectWithMessage('register.php', 'error', 'Could not validate email.');
}

$checkStmt->bind_param('s', $email);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    $checkStmt->close();
    redirectWithMessage('register.php', 'error', 'Email already exists.');
}
$checkStmt->close();

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$role = 'buyer';

$insertStmt = $connection->prepare('INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
if (!$insertStmt) {
    redirectWithMessage('register.php', 'error', 'Could not create account.');
}

$insertStmt->bind_param('sssss', $fullName, $email, $phone, $hashedPassword, $role);

if ($insertStmt->execute()) {
    $insertStmt->close();
    redirectWithMessage('login.php', 'success', 'Registration successful. Please login.');
}

$insertStmt->close();
redirectWithMessage('register.php', 'error', 'Registration failed. Please try again.');
