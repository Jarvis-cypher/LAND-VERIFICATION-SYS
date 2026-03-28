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
    header('Location: ' . $baseUrl . '/admin/all_requests.php?error=' . urlencode('Invalid request method.'));
    exit;
}

$requestId = intval($_POST['request_id'] ?? 0);
$decision = trim($_POST['decision'] ?? '');
$remarks = trim($_POST['remarks'] ?? '');
$adminId = intval($_SESSION['user_id']);

$allowedDecisions = ['Approved', 'Incomplete', 'Suspicious', 'Rejected'];
if ($requestId <= 0) {
    header('Location: ' . $baseUrl . '/admin/all_requests.php?error=' . urlencode('Invalid request ID.'));
    exit;
}

if (!in_array($decision, $allowedDecisions, true)) {
    header('Location: ' . $baseUrl . '/admin/review_request.php?id=' . urlencode((string)$requestId) . '&error=' . urlencode('Invalid review decision.'));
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
    header('Location: ' . $baseUrl . '/admin/review_request.php?id=' . urlencode((string)$requestId) . '&error=' . urlencode('Database connection error.'));
    exit;
}

$requestColumns = getTableColumns($connection, 'verification_requests');
$reviewColumns = getTableColumns($connection, 'admin_reviews');

$requestIdColumn = pickColumn($requestColumns, ['id', 'request_id']) ?? 'id';
$reviewDecisionColumn = pickColumn($reviewColumns, ['decision', 'status']);
$reviewRemarksColumn = pickColumn($reviewColumns, ['remarks', 'comment', 'notes']);
$reviewDateColumn = pickColumn($reviewColumns, ['reviewed_at', 'created_at', 'updated_at']);

$requestCheckSql = "SELECT `$requestIdColumn` AS request_id FROM verification_requests WHERE `$requestIdColumn` = ? LIMIT 1";
$requestCheckStmt = $connection->prepare($requestCheckSql);
if (!$requestCheckStmt) {
    $connection->close();
    header('Location: ' . $baseUrl . '/admin/review_request.php?id=' . urlencode((string)$requestId) . '&error=' . urlencode('Could not validate request.'));
    exit;
}

$requestCheckStmt->bind_param('i', $requestId);
$requestCheckStmt->execute();
$requestCheckResult = $requestCheckStmt->get_result();
$requestExists = $requestCheckResult ? $requestCheckResult->fetch_assoc() : null;
$requestCheckStmt->close();

if (!$requestExists) {
    $connection->close();
    header('Location: ' . $baseUrl . '/admin/all_requests.php?error=' . urlencode('Request not found.'));
    exit;
}

$connection->begin_transaction();

try {
    $reviewFields = ['request_id', 'admin_id'];
    $reviewPlaceholders = ['?', '?'];
    $reviewTypes = 'ii';
    $reviewValues = [$requestId, $adminId];

    if ($reviewRemarksColumn !== null) {
        $reviewFields[] = "`$reviewRemarksColumn`";
        $reviewPlaceholders[] = '?';
        $reviewTypes .= 's';
        $reviewValues[] = $remarks;
    }

    if ($reviewDecisionColumn !== null) {
        $reviewFields[] = "`$reviewDecisionColumn`";
        $reviewPlaceholders[] = '?';
        $reviewTypes .= 's';
        $reviewValues[] = $decision;
    }

    if ($reviewDateColumn !== null && $reviewDateColumn === 'reviewed_at') {
        $reviewFields[] = "`$reviewDateColumn`";
        $reviewPlaceholders[] = 'NOW()';
    }

    $insertReviewSql = 'INSERT INTO admin_reviews (' . implode(', ', $reviewFields) . ') VALUES (' . implode(', ', $reviewPlaceholders) . ')';
    $insertReviewStmt = $connection->prepare($insertReviewSql);
    if (!$insertReviewStmt) {
        throw new Exception('Could not save admin review.');
    }

    $bindValues = [$reviewTypes];
    foreach ($reviewValues as $index => $value) {
        $bindValues[] = &$reviewValues[$index];
    }
    call_user_func_array([$insertReviewStmt, 'bind_param'], $bindValues);
    $insertReviewStmt->execute();
    $insertReviewStmt->close();

    $updateRequestSql = "UPDATE verification_requests SET status = ? WHERE `$requestIdColumn` = ?";
    $updateRequestStmt = $connection->prepare($updateRequestSql);
    if (!$updateRequestStmt) {
        throw new Exception('Could not update request status.');
    }

    $updateRequestStmt->bind_param('si', $decision, $requestId);
    $updateRequestStmt->execute();
    $updateRequestStmt->close();

    $connection->commit();
    $connection->close();

    header('Location: ' . $baseUrl . '/admin/review_request.php?id=' . urlencode((string)$requestId) . '&success=' . urlencode('Review decision saved successfully.'));
    exit;
} catch (Throwable $exception) {
    $connection->rollback();
    $connection->close();

    header('Location: ' . $baseUrl . '/admin/review_request.php?id=' . urlencode((string)$requestId) . '&error=' . urlencode($exception->getMessage()));
    exit;
}
