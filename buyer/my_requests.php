<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireBuyerAccess();

$baseUrl = '/land-verification-system';
$buyerId = intval($_SESSION['user_id'] ?? 0);
$buyerName = $_SESSION['full_name'] ?? 'Buyer';

$pageTitle = 'My Requests - Land Verification System';
$bodyClass = 'buyer-v2-page buyer-my-requests-page';

$statusOptions = ['Pending', 'Incomplete', 'Under Review', 'Approved', 'Suspicious', 'Rejected'];
$selectedStatus = trim($_GET['status'] ?? '');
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

$requests = [];
$dbNotice = '';

$connection = getDbConnection();
if ($connection) {
    // Keep query branches simple and beginner-friendly.
    if ($selectedStatus !== '' && $searchText !== '') {
        $sql = 'SELECT * FROM verification_requests
                WHERE user_id = ? AND status = ?
                AND (plot_reference LIKE ? OR property_location LIKE ?)
                ORDER BY id DESC';
        $stmt = $connection->prepare($sql);
        if ($stmt) {
            $searchLike = '%' . $searchText . '%';
            $stmt->bind_param('isss', $buyerId, $selectedStatus, $searchLike, $searchLike);
        }
    } elseif ($selectedStatus !== '') {
        $sql = 'SELECT * FROM verification_requests
                WHERE user_id = ? AND status = ?
                ORDER BY id DESC';
        $stmt = $connection->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('is', $buyerId, $selectedStatus);
        }
    } elseif ($searchText !== '') {
        $sql = 'SELECT * FROM verification_requests
                WHERE user_id = ?
                AND (plot_reference LIKE ? OR property_location LIKE ?)
                ORDER BY id DESC';
        $stmt = $connection->prepare($sql);
        if ($stmt) {
            $searchLike = '%' . $searchText . '%';
            $stmt->bind_param('iss', $buyerId, $searchLike, $searchLike);
        }
    } else {
        $sql = 'SELECT * FROM verification_requests WHERE user_id = ? ORDER BY id DESC';
        $stmt = $connection->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('i', $buyerId);
        }
    }

    if (!isset($stmt) || !$stmt) {
        $dbNotice = 'Could not load your requests right now.';
    } else {
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $requests[] = $row;
            }
        }

        $stmt->close();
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
            <a href="<?php echo $baseUrl; ?>/buyer/dashboard.php">Dashboard</a>
            <a href="<?php echo $baseUrl; ?>/buyer/my_requests.php" class="active">Requests</a>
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
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/new_request.php"><i class="fa-regular fa-square-plus"></i><span>New Request</span></a>
            <a class="item active" href="<?php echo $baseUrl; ?>/buyer/my_requests.php"><i class="fa-regular fa-folder-open"></i><span>My Requests</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/reports.php"><i class="fa-regular fa-chart-bar"></i><span>Reports</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </aside>

        <section class="buyer-v2-content">
            <div class="new-request-head">
                <h1>My Requests</h1>
            </div>

            <form class="my-requests-filter" method="GET" action="my_requests.php">
                <div class="field-group">
                    <label for="status">Filter by Status</label>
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
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" placeholder="Plot reference or location" value="<?php echo htmlspecialchars($searchText); ?>">
                </div>

                <button class="btn btn-primary" type="submit">Apply</button>
            </form>

            <?php if ($dbNotice !== ''): ?>
                <p class="buyer-v2-alert"><?php echo htmlspecialchars($dbNotice); ?></p>
            <?php endif; ?>

            <section class="panel-left my-requests-panel">
                <?php if (count($requests) === 0): ?>
                    <div class="buyer-v2-empty">You have not submitted any verification requests yet.</div>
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
                                <?php foreach ($requests as $request): ?>
                                    <?php
                                    $requestId = $request['id'] ?? '';
                                    $plotReference = $request['plot_reference'] ?? 'N/A';
                                    $propertyLocation = $request['property_location'] ?? 'N/A';
                                    $statusText = $request['status'] ?? 'Pending';
                                    $dateSubmitted = $request['created_at'] ?? ($request['submitted_at'] ?? '-');

                                    $statusClass = 'status-pending';
                                    if (strcasecmp((string)$statusText, 'Approved') === 0) {
                                        $statusClass = 'status-approved';
                                    } elseif (in_array((string)$statusText, ['Suspicious', 'Rejected'], true)) {
                                        $statusClass = 'status-flagged';
                                    }
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars((string)$requestId); ?></td>
                                        <td><?php echo htmlspecialchars((string)$plotReference); ?></td>
                                        <td><?php echo htmlspecialchars((string)$propertyLocation); ?></td>
                                        <td><span class="status-pill <?php echo $statusClass; ?>"><?php echo htmlspecialchars((string)$statusText); ?></span></td>
                                        <td><?php echo htmlspecialchars((string)$dateSubmitted); ?></td>
                                        <td>
                                            <a class="table-action" href="<?php echo $baseUrl; ?>/buyer/request_details.php?id=<?php echo urlencode((string)$requestId); ?>">View Details</a>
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

