<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = '/land-verification-system';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . $baseUrl . '/login.php?error=' . urlencode('Admin access required.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('Invalid request method.'));
    exit;
}

$actionType = trim($_POST['action_type'] ?? '');
$userId = intval($_POST['user_id'] ?? 0);
$currentAdminId = intval($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('Invalid user ID.'));
    exit;
}

$allowedActions = ['change_role', 'delete_user'];
if (!in_array($actionType, $allowedActions, true)) {
    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('Invalid action type.'));
    exit;
}

if ($actionType === 'delete_user' && $userId === $currentAdminId) {
    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('You cannot delete your own admin account.'));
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

    $fallback = @new mysqli('localhost', 'root', '', 'land_verification_system');
    if ($fallback->connect_error) {
        return null;
    }

    return $fallback;
}

function getTableColumns(mysqli $connection, string $tableName): array
{
    $columns = [];
    $result = $connection->query("SHOW COLUMNS FROM `$tableName`");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
    }

    return $columns;
}

function pickColumn(array $columns, array $candidates): ?string
{
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $columns, true)) {
            return $candidate;
        }
    }

    return null;
}

$connection = getDbConnection();
if (!$connection) {
    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('Database connection error.'));
    exit;
}

$userColumns = getTableColumns($connection, 'users');
$userIdColumn = pickColumn($userColumns, ['id', 'user_id']) ?? 'id';
$roleColumn = pickColumn($userColumns, ['role']) ?? 'role';
$nameColumn = pickColumn($userColumns, ['full_name', 'name']) ?? 'full_name';

$checkSql = "SELECT `$userIdColumn` AS user_id, `$roleColumn` AS role, `$nameColumn` AS full_name FROM users WHERE `$userIdColumn` = ? LIMIT 1";
$checkStmt = $connection->prepare($checkSql);
if (!$checkStmt) {
    $connection->close();
    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('Could not validate user record.'));
    exit;
}

$checkStmt->bind_param('i', $userId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();
$user = $checkResult ? $checkResult->fetch_assoc() : null;
$checkStmt->close();

if (!$user) {
    $connection->close();
    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('User not found.'));
    exit;
}

if ($actionType === 'change_role') {
    $newRole = trim($_POST['new_role'] ?? '');
    $allowedRoles = ['buyer', 'admin'];

    if (!in_array($newRole, $allowedRoles, true)) {
        $connection->close();
        header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('Invalid role selected.'));
        exit;
    }

    $updateSql = "UPDATE users SET `$roleColumn` = ? WHERE `$userIdColumn` = ?";
    $updateStmt = $connection->prepare($updateSql);
    if (!$updateStmt) {
        $connection->close();
        header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('Could not update user role.'));
        exit;
    }

    $updateStmt->bind_param('si', $newRole, $userId);
    $updateStmt->execute();
    $updateStmt->close();
    $connection->close();

    header('Location: ' . $baseUrl . '/admin/manage_users.php?success=' . urlencode('User role updated successfully.'));
    exit;
}

$deleteSql = "DELETE FROM users WHERE `$userIdColumn` = ?";
$deleteStmt = $connection->prepare($deleteSql);
if (!$deleteStmt) {
    $connection->close();
    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('Could not prepare delete action.'));
    exit;
}

try {
    $deleteStmt->bind_param('i', $userId);
    $deleteStmt->execute();
    $deleteStmt->close();
    $connection->close();

    header('Location: ' . $baseUrl . '/admin/manage_users.php?success=' . urlencode('User deleted successfully.'));
    exit;
} catch (Throwable $exception) {
    if ($deleteStmt) {
        $deleteStmt->close();
    }
    $connection->close();

    header('Location: ' . $baseUrl . '/admin/manage_users.php?error=' . urlencode('User could not be deleted. This account may still be linked to request records.'));
    exit;
}
?>
