<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireBuyerAccess();

$baseUrl = '/land-verification-system';
$buyerId = intval($_SESSION['user_id'] ?? 0);
$buyerName = $_SESSION['full_name'] ?? 'Buyer';

$pageTitle = 'Buyer Dashboard - Land Verification System';
$bodyClass = 'buyer-v2-page';

/**
 * Get mysqli connection from config/db.php.
 */
function getDbConnection(): ?mysqli
{
    require __DIR__ . '/../config/db.php';

    if (isset($conn) && $conn instanceof mysqli) {
        return $conn;
    }

    if (isset($mysqli) && $mysqli instanceof mysqli) {
        return $mysqli;
    }

    // Safe fallback for common local XAMPP setup.
    $fallback = @new mysqli('localhost', 'root', '', 'land_verification_system');
    if ($fallback->connect_error) {
        return null;
    }

    return $fallback;
}

/**
 * Find the first available column name from candidates.
 */
function pickColumn(array $columns, array $candidates): ?string
{
    foreach ($candidates as $column) {
        if (in_array($column, $columns, true)) {
            return $column;
        }
    }
    return null;
}

/**
 * Read first non-empty field from the row.
 */
function rowValue(array $row, array $keys, string $default = 'N/A'): string
{
    foreach ($keys as $key) {
        if (isset($row[$key])) {
            $value = trim((string)$row[$key]);
            if ($value !== '') {
                return $value;
            }
        }
    }
    return $default;
}

$totalRequests = 0;
$pendingRequests = 0;
$approvedRequests = 0;
$flaggedRequests = 0;
$recentRequests = [];
$activityItems = [];
$dbNotice = '';

$connection = getDbConnection();
if ($connection) {
    $columns = [];
    $columnsQuery = $connection->query('SHOW COLUMNS FROM verification_requests');

    if ($columnsQuery) {
        while ($columnRow = $columnsQuery->fetch_assoc()) {
            $columns[] = $columnRow['Field'];
        }
    }

    $buyerColumn = pickColumn($columns, ['user_id', 'buyer_id', 'created_by']);
    $statusColumn = pickColumn($columns, ['status', 'request_status']);
    $idColumn = pickColumn($columns, ['id', 'request_id']);
    $plotColumn = pickColumn($columns, ['plot_reference', 'land_certificate_no', 'certificate_number']);
    $locationColumn = pickColumn($columns, ['property_location', 'location', 'property_address']);
    $dateColumn = pickColumn($columns, ['created_at', 'submitted_at', 'date_submitted', 'request_date']);

    if ($buyerColumn !== null) {
        // Total
        $sqlTotal = "SELECT COUNT(*) AS total_count FROM verification_requests WHERE `$buyerColumn` = ?";
        $stmtTotal = $connection->prepare($sqlTotal);
        if ($stmtTotal) {
            $stmtTotal->bind_param('i', $buyerId);
            $stmtTotal->execute();
            $resultTotal = $stmtTotal->get_result();
            $rowTotal = $resultTotal ? $resultTotal->fetch_assoc() : null;
            $totalRequests = intval($rowTotal['total_count'] ?? 0);
            $stmtTotal->close();
        }

        // Pending-like statuses: Pending, Under Review, Incomplete
        if ($statusColumn !== null) {
            $pendingStatuses = ['Pending', 'Under Review', 'Incomplete'];
            $pendingPlaceholders = implode(',', array_fill(0, count($pendingStatuses), '?'));
            $sqlPending = "SELECT COUNT(*) AS total_count FROM verification_requests WHERE `$buyerColumn` = ? AND `$statusColumn` IN ($pendingPlaceholders)";
            $stmtPending = $connection->prepare($sqlPending);

            if ($stmtPending) {
                $types = 'i' . str_repeat('s', count($pendingStatuses));
                $params = array_merge([$buyerId], $pendingStatuses);
                $bindArgs = [$types];
                foreach ($params as $k => $v) {
                    $bindArgs[] = &$params[$k];
                }
                call_user_func_array([$stmtPending, 'bind_param'], $bindArgs);

                $stmtPending->execute();
                $resultPending = $stmtPending->get_result();
                $rowPending = $resultPending ? $resultPending->fetch_assoc() : null;
                $pendingRequests = intval($rowPending['total_count'] ?? 0);
                $stmtPending->close();
            }

            // Approved
            $sqlApproved = "SELECT COUNT(*) AS total_count FROM verification_requests WHERE `$buyerColumn` = ? AND `$statusColumn` = ?";
            $stmtApproved = $connection->prepare($sqlApproved);
            if ($stmtApproved) {
                $approvedStatus = 'Approved';
                $stmtApproved->bind_param('is', $buyerId, $approvedStatus);
                $stmtApproved->execute();
                $resultApproved = $stmtApproved->get_result();
                $rowApproved = $resultApproved ? $resultApproved->fetch_assoc() : null;
                $approvedRequests = intval($rowApproved['total_count'] ?? 0);
                $stmtApproved->close();
            }

            // Suspicious / Rejected
            $flagStatuses = ['Suspicious', 'Rejected'];
            $flagPlaceholders = implode(',', array_fill(0, count($flagStatuses), '?'));
            $sqlFlag = "SELECT COUNT(*) AS total_count FROM verification_requests WHERE `$buyerColumn` = ? AND `$statusColumn` IN ($flagPlaceholders)";
            $stmtFlag = $connection->prepare($sqlFlag);
            if ($stmtFlag) {
                $types = 'i' . str_repeat('s', count($flagStatuses));
                $params = array_merge([$buyerId], $flagStatuses);
                $bindArgs = [$types];
                foreach ($params as $k => $v) {
                    $bindArgs[] = &$params[$k];
                }
                call_user_func_array([$stmtFlag, 'bind_param'], $bindArgs);

                $stmtFlag->execute();
                $resultFlag = $stmtFlag->get_result();
                $rowFlag = $resultFlag ? $resultFlag->fetch_assoc() : null;
                $flaggedRequests = intval($rowFlag['total_count'] ?? 0);
                $stmtFlag->close();
            }
        }

        // Recent requests for table
        $orderColumn = $dateColumn ?? $idColumn ?? $buyerColumn;
        $sqlRecent = "SELECT * FROM verification_requests WHERE `$buyerColumn` = ? ORDER BY `$orderColumn` DESC LIMIT 10";
        $stmtRecent = $connection->prepare($sqlRecent);
        if ($stmtRecent) {
            $stmtRecent->bind_param('i', $buyerId);
            $stmtRecent->execute();
            $resultRecent = $stmtRecent->get_result();
            if ($resultRecent) {
                while ($row = $resultRecent->fetch_assoc()) {
                    $recentRequests[] = $row;
                }
            }
            $stmtRecent->close();
        }

        // Build 3 recent activity lines from newest requests
        $activitySource = array_slice($recentRequests, 0, 3);
        foreach ($activitySource as $item) {
            $requestIdValue = rowValue($item, ['id', 'request_id'], '#');
            $statusText = rowValue($item, ['status', 'request_status'], 'Submitted');
            $activityItems[] = 'Request #' . $requestIdValue . ' ' . strtolower($statusText);
        }
    } else {
        $dbNotice = 'Could not map buyer column in verification_requests table.';
    }

    $connection->close();
} else {
    $dbNotice = 'Database connection is not available right now.';
}

include __DIR__ . '/../includes/header.php';
?>

<header class="buyer-v2-topbar">
    <div class="container buyer-v2-topbar-inner">
        <div class="buyer-v2-brand">
            <span class="brand-icon"><i class="fa-solid fa-shield-halved"></i></span>
            <span>LandVerify</span>
        </div>

        <nav class="buyer-v2-topnav" aria-label="Top Navigation">
            <a href="<?php echo $baseUrl; ?>/buyer/dashboard.php" class="active">Dashboard</a>
            <a href="<?php echo $baseUrl; ?>/buyer/my_requests.php">Requests</a>
            <a href="<?php echo $baseUrl; ?>/buyer/reports.php">Reports</a>
        </nav>

        <div class="buyer-v2-user">
            <span class="initials"><?php echo htmlspecialchars(strtoupper(substr($buyerName, 0, 1))); ?></span>
            <span class="name"><?php echo htmlspecialchars($buyerName); ?></span>
        </div>
    </div>
</header>

<main class="buyer-v2-main">
    <div class="container buyer-v2-layout">
        <aside class="buyer-v2-sidebar">
            <a class="item active" href="<?php echo $baseUrl; ?>/buyer/dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/new_request.php"><i class="fa-regular fa-square-plus"></i><span>New Request</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/my_requests.php"><i class="fa-regular fa-folder-open"></i><span>My Requests</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/reports.php"><i class="fa-regular fa-chart-bar"></i><span>Reports</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </aside>

        <section class="buyer-v2-content">
            <?php if ($dbNotice !== ''): ?>
                <p class="buyer-v2-alert"><?php echo htmlspecialchars($dbNotice); ?></p>
            <?php endif; ?>

            <div class="buyer-v2-summary-grid">
                <article class="sum-card blue">
                    <h3>Total Requests</h3>
                    <p><?php echo intval($totalRequests); ?></p>
                </article>
                <article class="sum-card amber">
                    <h3>Pending</h3>
                    <p><?php echo intval($pendingRequests); ?></p>
                </article>
                <article class="sum-card green">
                    <h3>Approved</h3>
                    <p><?php echo intval($approvedRequests); ?></p>
                </article>
                <article class="sum-card red">
                    <h3>Suspicious / Rejected</h3>
                    <p><?php echo intval($flaggedRequests); ?></p>
                </article>
            </div>

            <div class="buyer-v2-cta-wrap">
                <a class="btn btn-primary" href="<?php echo $baseUrl; ?>/buyer/new_request.php">Start New Request</a>
            </div>

            <div class="buyer-v2-panels">
                <section class="panel-left">
                    <h2>Recent Requests</h2>

                    <?php if (count($recentRequests) === 0): ?>
                        <div class="buyer-v2-empty">
                            You have not submitted any verification requests yet.
                        </div>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="buyer-v2-table">
                                <thead>
                                    <tr>
                                        <th>Request ID</th>
                                        <th>Plot Reference</th>
                                        <th>Property Location</th>
                                        <th>Status</th>
                                        <th>Date Submitted</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentRequests as $request): ?>
                                        <?php
                                        $requestIdValue = rowValue($request, ['id', 'request_id'], '#');
                                        $plotReference = rowValue($request, ['plot_reference', 'land_certificate_no', 'certificate_number']);
                                        $propertyLocation = rowValue($request, ['property_location', 'location', 'property_address']);
                                        $statusText = rowValue($request, ['status', 'request_status'], 'Pending');
                                        $submittedDate = rowValue($request, ['created_at', 'submitted_at', 'date_submitted', 'request_date'], '-');

                                        $statusClass = 'status-pending';
                                        if (strcasecmp($statusText, 'Approved') === 0) {
                                            $statusClass = 'status-approved';
                                        } elseif (strcasecmp($statusText, 'Suspicious') === 0 || strcasecmp($statusText, 'Rejected') === 0) {
                                            $statusClass = 'status-flagged';
                                        }
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($requestIdValue); ?></td>
                                            <td><?php echo htmlspecialchars($plotReference); ?></td>
                                            <td><?php echo htmlspecialchars($propertyLocation); ?></td>
                                            <td><span class="status-pill <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusText); ?></span></td>
                                            <td><?php echo htmlspecialchars($submittedDate); ?></td>
                                            <td>
                                                <a class="table-action" href="<?php echo $baseUrl; ?>/buyer/request_details.php?id=<?php echo urlencode((string)$requestIdValue); ?>">View Details</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <aside class="panel-right">
                    <article class="side-card">
                        <h3>Activity &amp; Status</h3>
                        <?php if (count($activityItems) === 0): ?>
                            <p class="muted">No recent activity yet.</p>
                        <?php else: ?>
                            <ul class="activity-list">
                                <?php foreach ($activityItems as $activity): ?>
                                    <li><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($activity); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>

                    <article class="side-card">
                        <h3>Request Status</h3>
                        <div class="status-flow">
                            <span>Submitted</span>
                            <span>Under Review</span>
                            <span>Approved</span>
                            <span>Suspicious / Rejected</span>
                        </div>
                    </article>
                </aside>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>

