<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireAdminAccess();

$baseUrl = '/land-verification-system';
$adminId = intval($_SESSION['user_id'] ?? 0);
$adminName = $_SESSION['full_name'] ?? 'Admin';

$pageTitle = 'Admin Dashboard - Land Verification System';
$bodyClass = 'admin-dashboard-page';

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

function getCountByStatuses(mysqli $connection, array $statuses): int
{
    if (count($statuses) === 0) {
        return 0;
    }

    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $sql = "SELECT COUNT(*) AS total_count FROM verification_requests WHERE status IN ($placeholders)";
    $stmt = $connection->prepare($sql);

    if (!$stmt) {
        return 0;
    }

    $types = str_repeat('s', count($statuses));
    $bindValues = [$types];

    foreach ($statuses as $index => $status) {
        $bindValues[] = &$statuses[$index];
    }

    call_user_func_array([$stmt, 'bind_param'], $bindValues);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return intval($row['total_count'] ?? 0);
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

$newRequests = 0;
$underReviewRequests = 0;
$approvedRequests = 0;
$flaggedRequests = 0;
$distribution = [
    'Approved' => 0,
    'Pending' => 0,
    'Under Review' => 0,
    'Suspicious / Rejected' => 0,
];
$recentRequests = [];
$recentActivity = [];
$dbNotice = '';

$connection = getDbConnection();
if ($connection) {
    $requestColumns = getTableColumns($connection, 'verification_requests');
    $reviewColumns = getTableColumns($connection, 'admin_reviews');

    $requestDateColumn = pickColumn($requestColumns, ['created_at', 'submitted_at', 'date_submitted', 'request_date']);
    $reviewDateColumn = pickColumn($reviewColumns, ['reviewed_at', 'created_at', 'updated_at']);
    $reviewDecisionColumn = pickColumn($reviewColumns, ['decision', 'status', 'remarks']);

    $newRequests = getCountByStatuses($connection, ['Pending']);
    $underReviewRequests = getCountByStatuses($connection, ['Under Review', 'Incomplete']);
    $approvedRequests = getCountByStatuses($connection, ['Approved']);
    $flaggedRequests = getCountByStatuses($connection, ['Suspicious', 'Rejected']);

    $distribution['Approved'] = $approvedRequests;
    $distribution['Pending'] = $newRequests;
    $distribution['Under Review'] = $underReviewRequests;
    $distribution['Suspicious / Rejected'] = $flaggedRequests;

    $requestDateSelect = $requestDateColumn ? "vr.`$requestDateColumn` AS submitted_date" : "'' AS submitted_date";
    $recentRequestsSql = "
        SELECT vr.id, vr.property_location, vr.status, $requestDateSelect, u.full_name
        FROM verification_requests vr
        LEFT JOIN users u ON u.id = vr.user_id
        ORDER BY vr.id DESC
        LIMIT 6
    ";
    $recentRequestsResult = $connection->query($recentRequestsSql);
    if ($recentRequestsResult) {
        while ($row = $recentRequestsResult->fetch_assoc()) {
            $recentRequests[] = $row;
        }
    }

    if ($reviewDateColumn !== null) {
        $reviewDateSelect = "ar.`$reviewDateColumn` AS activity_date";
        $reviewDecisionSelect = $reviewDecisionColumn !== null
            ? "ar.`$reviewDecisionColumn` AS decision_text"
            : "'' AS decision_text";

        $recentActivitySql = "
            SELECT ar.request_id, $reviewDateSelect, $reviewDecisionSelect, vr.status AS request_status
            FROM admin_reviews ar
            LEFT JOIN verification_requests vr ON vr.id = ar.request_id
            ORDER BY ar.`$reviewDateColumn` DESC, ar.id DESC
            LIMIT 5
        ";
        $recentActivityResult = $connection->query($recentActivitySql);
        if ($recentActivityResult) {
            while ($row = $recentActivityResult->fetch_assoc()) {
                $decisionText = trim((string)($row['decision_text'] ?? ''));
                if ($decisionText === '') {
                    $decisionText = trim((string)($row['request_status'] ?? 'updated'));
                }

                $recentActivity[] = [
                    'text' => 'Request #' . ($row['request_id'] ?? '-') . ' ' . strtolower($decisionText),
                    'date' => $row['activity_date'] ?? '',
                ];
            }
        }
    }

    if (count($recentActivity) === 0) {
        $fallbackDateSelect = $requestDateColumn ? "`$requestDateColumn` AS activity_date" : "'' AS activity_date";
        $requestActivitySql = "
            SELECT id, status, $fallbackDateSelect
            FROM verification_requests
            ORDER BY id DESC
            LIMIT 5
        ";
        $requestActivityResult = $connection->query($requestActivitySql);
        if ($requestActivityResult) {
            while ($row = $requestActivityResult->fetch_assoc()) {
                $statusText = trim((string)($row['status'] ?? 'submitted'));
                if ($statusText === '') {
                    $statusText = 'submitted';
                }

                $recentActivity[] = [
                    'text' => 'Request #' . ($row['id'] ?? '-') . ' ' . strtolower($statusText),
                    'date' => $row['activity_date'] ?? '',
                ];
            }
        }
    }

    $connection->close();
} else {
    $dbNotice = 'Database connection is not available right now.';
}

$distributionTotal = array_sum($distribution);
$adminInitial = strtoupper(substr($adminName, 0, 1));

include __DIR__ . '/../includes/header.php';
?>

<header class="admin-topbar">
    <div class="container admin-topbar-inner">
        <div class="admin-title-block">
            <p class="admin-eyebrow">Pre-Purchase Land Verification System</p>
            <h1>Admin Dashboard</h1>
        </div>

        <div class="admin-topbar-meta">
            <span class="admin-system-chip">LandVerify</span>
            <div class="admin-user-badge">
                <span class="admin-user-initial"><?php echo htmlspecialchars($adminInitial); ?></span>
                <div>
                    <strong><?php echo htmlspecialchars($adminName); ?></strong>
                    <small>Administrator</small>
                </div>
            </div>
        </div>
    </div>
</header>

<main class="admin-main">
    <div class="container admin-layout">
        <aside class="admin-sidebar">
            <a class="item active" href="<?php echo $baseUrl; ?>/admin/dashboard.php">
                <i class="fa-solid fa-chart-line"></i><span>Dashboard</span>
            </a>
            <a class="item" href="<?php echo $baseUrl; ?>/admin/all_requests.php">
                <i class="fa-regular fa-folder-open"></i><span>All Requests</span>
            </a>
            <a class="item" href="<?php echo $baseUrl; ?>/admin/review_request.php">
                <i class="fa-regular fa-pen-to-square"></i><span>Review Requests</span>
            </a>
            <a class="item" href="<?php echo $baseUrl; ?>/admin/manage_users.php">
                <i class="fa-regular fa-user"></i><span>Users</span>
            </a>
            <a class="item" href="<?php echo $baseUrl; ?>/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
            </a>
        </aside>

        <section class="admin-content">
            <?php if ($dbNotice !== ''): ?>
                <p class="admin-alert"><?php echo htmlspecialchars($dbNotice); ?></p>
            <?php endif; ?>

            <div class="admin-summary-grid">
                <article class="admin-stat-card blue">
                    <p>New Requests</p>
                    <h2><?php echo intval($newRequests); ?></h2>
                </article>
                <article class="admin-stat-card amber">
                    <p>Under Review</p>
                    <h2><?php echo intval($underReviewRequests); ?></h2>
                </article>
                <article class="admin-stat-card green">
                    <p>Approved Cases</p>
                    <h2><?php echo intval($approvedRequests); ?></h2>
                </article>
                <article class="admin-stat-card red">
                    <p>Suspicious / Rejected</p>
                    <h2><?php echo intval($flaggedRequests); ?></h2>
                </article>
            </div>

            <div class="admin-main-panels">
                <section class="admin-panel admin-overview-panel">
                    <div class="admin-panel-head">
                        <h2>Verification Requests Overview</h2>
                        <span>Live case summary</span>
                    </div>

                    <div class="admin-overview-bars">
                        <?php foreach ($distribution as $label => $value): ?>
                            <?php $percentage = $distributionTotal > 0 ? round(($value / $distributionTotal) * 100) : 0; ?>
                            <div class="overview-row">
                                <div class="overview-labels">
                                    <strong><?php echo htmlspecialchars($label); ?></strong>
                                    <span><?php echo intval($value); ?> requests</span>
                                </div>
                                <div class="overview-track">
                                    <span style="width: <?php echo intval($percentage); ?>%;"></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="admin-panel admin-distribution-panel">
                    <div class="admin-panel-head">
                        <h2>Case Status Distribution</h2>
                        <span>Current status mix</span>
                    </div>

                    <div class="admin-distribution-list">
                        <?php foreach ($distribution as $label => $value): ?>
                            <?php $percentage = $distributionTotal > 0 ? round(($value / $distributionTotal) * 100) : 0; ?>
                            <div class="distribution-item">
                                <div>
                                    <strong><?php echo htmlspecialchars($label); ?></strong>
                                    <small><?php echo intval($percentage); ?>%</small>
                                </div>
                                <span><?php echo intval($value); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <div class="admin-lower-grid">
                <aside class="admin-side-panels">
                    <section class="admin-panel">
                        <div class="admin-panel-head">
                            <h2>Status Overview</h2>
                        </div>

                        <ul class="admin-status-list">
                            <li><span>Pending</span><strong><?php echo intval($newRequests); ?></strong></li>
                            <li><span>Under Review / Incomplete</span><strong><?php echo intval($underReviewRequests); ?></strong></li>
                            <li><span>Approved</span><strong><?php echo intval($approvedRequests); ?></strong></li>
                            <li><span>Suspicious / Rejected</span><strong><?php echo intval($flaggedRequests); ?></strong></li>
                        </ul>
                    </section>

                    <section class="admin-panel">
                        <div class="admin-panel-head">
                            <h2>Recent Admin Activity</h2>
                        </div>

                        <?php if (count($recentActivity) === 0): ?>
                            <p class="muted">No recent review activity yet.</p>
                        <?php else: ?>
                            <ul class="activity-list admin-activity-list">
                                <?php foreach ($recentActivity as $activity): ?>
                                    <li>
                                        <i class="fa-solid fa-circle-check"></i>
                                        <div>
                                            <span><?php echo htmlspecialchars((string)$activity['text']); ?></span>
                                            <small><?php echo htmlspecialchars((string)$activity['date']); ?></small>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>
                </aside>

                <section class="admin-panel admin-table-panel">
                    <div class="admin-panel-head">
                        <h2>Recent Verification Requests</h2>
                    </div>

                    <?php if (count($recentRequests) === 0): ?>
                        <div class="buyer-v2-empty">No verification requests available yet.</div>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Request ID</th>
                                        <th>Buyer Name</th>
                                        <th>Property Location</th>
                                        <th>Status</th>
                                        <th>Date Submitted</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentRequests as $request): ?>
                                        <?php
                                        $statusText = $request['status'] ?? 'Pending';
                                        $statusClass = 'status-pending';
                                        if (strcasecmp((string)$statusText, 'Approved') === 0) {
                                            $statusClass = 'status-approved';
                                        } elseif (in_array((string)$statusText, ['Suspicious', 'Rejected'], true)) {
                                            $statusClass = 'status-flagged';
                                        }
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars((string)($request['id'] ?? '')); ?></td>
                                            <td><?php echo htmlspecialchars((string)($request['full_name'] ?? 'Unknown Buyer')); ?></td>
                                            <td><?php echo htmlspecialchars((string)($request['property_location'] ?? 'N/A')); ?></td>
                                            <td><span class="status-pill <?php echo $statusClass; ?>"><?php echo htmlspecialchars((string)$statusText); ?></span></td>
                                            <td><?php echo htmlspecialchars((string)($request['submitted_date'] ?? '-')); ?></td>
                                            <td>
                                                <a class="table-action" href="<?php echo $baseUrl; ?>/admin/review_request.php?id=<?php echo urlencode((string)($request['id'] ?? '')); ?>">Review Request</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
