<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireAdminAccess();

$baseUrl = '/land-verification-system';
$adminName = $_SESSION['full_name'] ?? 'Admin';

$pageTitle = 'All Verification Requests - Land Verification System';
$bodyClass = 'admin-dashboard-page admin-all-requests-page';

$statusOptions = ['Pending', 'Incomplete', 'Under Review', 'Approved', 'Suspicious', 'Rejected'];
$selectedStatus = trim($_GET['status'] ?? '');
$selectedDate = trim($_GET['date'] ?? '');
$searchText = trim($_GET['search'] ?? '');

if (!in_array($selectedStatus, $statusOptions, true)) {
    $selectedStatus = '';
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
$requests = [];
$dbNotice = '';

$connection = getDbConnection();
if ($connection) {
    $requestColumns = getTableColumns($connection, 'verification_requests');
    $userColumns = getTableColumns($connection, 'users');

    $requestDateColumn = pickColumn($requestColumns, ['created_at', 'submitted_at', 'date_submitted', 'request_date']);
    $requestIdColumn = pickColumn($requestColumns, ['id', 'request_id']) ?? 'id';
    $requestUserColumn = pickColumn($requestColumns, ['user_id', 'buyer_id']) ?? 'user_id';
    $requestLocationColumn = pickColumn($requestColumns, ['property_location', 'location']) ?? 'property_location';
    $requestPlotColumn = pickColumn($requestColumns, ['plot_reference', 'land_certificate_number']) ?? 'plot_reference';
    $userNameColumn = pickColumn($userColumns, ['full_name', 'name']) ?? 'full_name';

    $newRequests = getCountByStatuses($connection, ['Pending']);
    $underReviewRequests = getCountByStatuses($connection, ['Under Review', 'Incomplete']);
    $approvedRequests = getCountByStatuses($connection, ['Approved']);
    $flaggedRequests = getCountByStatuses($connection, ['Suspicious', 'Rejected']);

    $params = [];
    $types = '';
    $whereParts = [];

    if ($selectedStatus !== '') {
        $whereParts[] = 'vr.status = ?';
        $types .= 's';
        $params[] = $selectedStatus;
    }

    if ($selectedDate !== '' && $requestDateColumn !== null) {
        $whereParts[] = "DATE(vr.`$requestDateColumn`) = ?";
        $types .= 's';
        $params[] = $selectedDate;
    }

    if ($searchText !== '') {
        $whereParts[] = "(
            CAST(vr.`$requestIdColumn` AS CHAR) LIKE ?
            OR u.`$userNameColumn` LIKE ?
            OR vr.`$requestLocationColumn` LIKE ?
        )";
        $searchLike = '%' . $searchText . '%';
        $types .= 'sss';
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
    }

    $dateSelect = $requestDateColumn ? "vr.`$requestDateColumn` AS submitted_date" : "'' AS submitted_date";

    $sql = "
        SELECT
            vr.`$requestIdColumn` AS request_id,
            vr.`$requestPlotColumn` AS plot_reference,
            vr.`$requestLocationColumn` AS property_location,
            vr.status,
            $dateSelect,
            u.`$userNameColumn` AS buyer_name
        FROM verification_requests vr
        LEFT JOIN users u ON u.id = vr.`$requestUserColumn`
    ";

    if (count($whereParts) > 0) {
        $sql .= ' WHERE ' . implode(' AND ', $whereParts);
    }

    $sql .= " ORDER BY vr.`$requestIdColumn` DESC";

    $stmt = $connection->prepare($sql);
    if ($stmt) {
        if ($types !== '') {
            $bindValues = [$types];
            foreach ($params as $index => $value) {
                $bindValues[] = &$params[$index];
            }
            call_user_func_array([$stmt, 'bind_param'], $bindValues);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $requests[] = $row;
            }
        }
        $stmt->close();
    } else {
        $dbNotice = 'Could not load verification requests right now.';
    }

    $connection->close();
} else {
    $dbNotice = 'Database connection is not available right now.';
}

$adminInitial = strtoupper(substr($adminName, 0, 1));

include __DIR__ . '/../includes/header.php';
?>

<header class="admin-topbar">
    <div class="container admin-topbar-inner">
        <div class="admin-title-block">
            <p class="admin-eyebrow">Pre-Purchase Land Verification System</p>
            <h1>All Verification Requests</h1>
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
            <a class="item" href="<?php echo $baseUrl; ?>/admin/dashboard.php">
                <i class="fa-solid fa-chart-line"></i><span>Dashboard</span>
            </a>
            <a class="item active" href="<?php echo $baseUrl; ?>/admin/all_requests.php">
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
                    <p>Approved</p>
                    <h2><?php echo intval($approvedRequests); ?></h2>
                </article>
                <article class="admin-stat-card red">
                    <p>Suspicious / Rejected</p>
                    <h2><?php echo intval($flaggedRequests); ?></h2>
                </article>
            </div>

            <section class="admin-panel admin-filters-panel">
                <form class="admin-filters-grid" method="GET" action="all_requests.php">
                    <div class="field-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">All Statuses</option>
                            <?php foreach ($statusOptions as $status): ?>
                                <option value="<?php echo htmlspecialchars($status); ?>" <?php echo ($selectedStatus === $status) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($status); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field-group">
                        <label for="date">Date Submitted</label>
                        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">
                    </div>

                    <div class="field-group">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" placeholder="Request ID, buyer name or location" value="<?php echo htmlspecialchars($searchText); ?>">
                    </div>

                    <button class="btn btn-primary admin-filter-btn" type="submit">Apply Filters</button>
                </form>
            </section>

            <section class="admin-panel admin-table-panel">
                <div class="admin-panel-head">
                    <h2>All Verification Requests</h2>
                    <span><?php echo intval(count($requests)); ?> result(s)</span>
                </div>

                <?php if (count($requests) === 0): ?>
                    <div class="buyer-v2-empty">No verification requests found for the selected filters.</div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Buyer Name</th>
                                    <th>Property Location</th>
                                    <th>Date Submitted</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $request): ?>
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
                                        <td><?php echo htmlspecialchars((string)($request['request_id'] ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($request['buyer_name'] ?? 'Unknown Buyer')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($request['property_location'] ?? 'N/A')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($request['submitted_date'] ?? '-')); ?></td>
                                        <td><span class="status-pill <?php echo $statusClass; ?>"><?php echo htmlspecialchars((string)$statusText); ?></span></td>
                                        <td class="admin-actions-cell">
                                            <a class="table-action" href="<?php echo $baseUrl; ?>/admin/review_request.php?id=<?php echo urlencode((string)($request['request_id'] ?? '')); ?>">View Details</a>
                                            <a class="table-action" href="<?php echo $baseUrl; ?>/admin/review_request.php?id=<?php echo urlencode((string)($request['request_id'] ?? '')); ?>">Review Request</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </section>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
