<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireAdminAccess();

$baseUrl = '/land-verification-system';
$adminId = intval($_SESSION['user_id'] ?? 0);
$adminName = $_SESSION['full_name'] ?? 'Admin';

$pageTitle = 'Manage Users - Land Verification System';
$bodyClass = 'admin-dashboard-page admin-manage-users-page';

$roleOptions = ['buyer', 'admin'];
$selectedRole = trim($_GET['role'] ?? '');
$searchText = trim($_GET['search'] ?? '');
$viewUserId = intval($_GET['view'] ?? 0);
$successMessage = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$errorMessage = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';

if (!in_array($selectedRole, $roleOptions, true)) {
    $selectedRole = '';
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

$users = [];
$selectedUser = null;
$dbNotice = '';

$connection = getDbConnection();
if ($connection) {
    $userColumns = getTableColumns($connection, 'users');

    $userIdColumn = pickColumn($userColumns, ['id', 'user_id']) ?? 'id';
    $nameColumn = pickColumn($userColumns, ['full_name', 'name']) ?? 'full_name';
    $emailColumn = pickColumn($userColumns, ['email']) ?? 'email';
    $phoneColumn = pickColumn($userColumns, ['phone', 'phone_number']) ?? 'phone';
    $roleColumn = pickColumn($userColumns, ['role']) ?? 'role';
    $dateColumn = pickColumn($userColumns, ['created_at', 'registered_at', 'date_created', 'created_on']);

    $params = [];
    $types = '';
    $whereParts = [];

    if ($selectedRole !== '') {
        $whereParts[] = "`$roleColumn` = ?";
        $types .= 's';
        $params[] = $selectedRole;
    }

    if ($searchText !== '') {
        $whereParts[] = "(`$nameColumn` LIKE ? OR `$emailColumn` LIKE ? OR `$phoneColumn` LIKE ?)";
        $searchLike = '%' . $searchText . '%';
        $types .= 'sss';
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
    }

    $dateSelect = $dateColumn ? "`$dateColumn` AS created_date" : "'' AS created_date";
    $sql = "SELECT `$userIdColumn` AS user_id, `$nameColumn` AS full_name, `$emailColumn` AS email, `$phoneColumn` AS phone, `$roleColumn` AS role, $dateSelect FROM users";

    if (count($whereParts) > 0) {
        $sql .= ' WHERE ' . implode(' AND ', $whereParts);
    }

    $orderColumn = $dateColumn ?? $userIdColumn;
    $sql .= " ORDER BY `$orderColumn` DESC";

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
                $users[] = $row;
            }
        }
        $stmt->close();
    } else {
        $dbNotice = 'Could not load users right now.';
    }

    if ($viewUserId > 0) {
        $detailSql = "SELECT `$userIdColumn` AS user_id, `$nameColumn` AS full_name, `$emailColumn` AS email, `$phoneColumn` AS phone, `$roleColumn` AS role, $dateSelect FROM users WHERE `$userIdColumn` = ? LIMIT 1";
        $detailStmt = $connection->prepare($detailSql);
        if ($detailStmt) {
            $detailStmt->bind_param('i', $viewUserId);
            $detailStmt->execute();
            $detailResult = $detailStmt->get_result();
            $selectedUser = $detailResult ? $detailResult->fetch_assoc() : null;
            $detailStmt->close();
        }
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
            <h1>Manage Users</h1>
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
            <a class="item" href="<?php echo $baseUrl; ?>/admin/all_requests.php">
                <i class="fa-regular fa-folder-open"></i><span>All Requests</span>
            </a>
            <a class="item" href="<?php echo $baseUrl; ?>/admin/review_request.php">
                <i class="fa-regular fa-pen-to-square"></i><span>Review Requests</span>
            </a>
            <a class="item active" href="<?php echo $baseUrl; ?>/admin/manage_users.php">
                <i class="fa-regular fa-user"></i><span>Users</span>
            </a>
            <a class="item" href="<?php echo $baseUrl; ?>/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
            </a>
        </aside>

        <section class="admin-content">
            <?php if ($errorMessage !== ''): ?>
                <p class="admin-alert"><?php echo $errorMessage; ?></p>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <p class="buyer-v2-alert success"><?php echo $successMessage; ?></p>
            <?php endif; ?>

            <?php if ($dbNotice !== ''): ?>
                <p class="admin-alert"><?php echo htmlspecialchars($dbNotice); ?></p>
            <?php endif; ?>

            <section class="admin-panel admin-users-filters-panel">
                <form class="admin-users-filters-grid" method="GET" action="manage_users.php">
                    <div class="field-group">
                        <label for="role">Role</label>
                        <select id="role" name="role">
                            <option value="">All Roles</option>
                            <?php foreach ($roleOptions as $roleOption): ?>
                                <option value="<?php echo htmlspecialchars($roleOption); ?>" <?php echo ($selectedRole === $roleOption) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($roleOption)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field-group">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" placeholder="Name, email or phone" value="<?php echo htmlspecialchars($searchText); ?>">
                    </div>

                    <button class="btn btn-primary admin-filter-btn" type="submit">Apply Filters</button>
                    <a class="btn action-draft" href="<?php echo $baseUrl; ?>/admin/manage_users.php">Refresh</a>
                </form>
            </section>

            <?php if ($selectedUser): ?>
                <section class="admin-panel admin-user-detail-panel">
                    <div class="admin-panel-head">
                        <h2>User Details</h2>
                        <span>User ID: <?php echo htmlspecialchars((string)($selectedUser['user_id'] ?? '')); ?></span>
                    </div>

                    <div class="details-grid two-col">
                        <div><strong>Full Name:</strong> <?php echo htmlspecialchars((string)($selectedUser['full_name'] ?? 'N/A')); ?></div>
                        <div><strong>Email:</strong> <?php echo htmlspecialchars((string)($selectedUser['email'] ?? 'N/A')); ?></div>
                        <div><strong>Phone:</strong> <?php echo htmlspecialchars((string)($selectedUser['phone'] ?? 'N/A')); ?></div>
                        <div><strong>Role:</strong> <?php echo htmlspecialchars((string)($selectedUser['role'] ?? 'N/A')); ?></div>
                        <div><strong>Date Created:</strong> <?php echo htmlspecialchars((string)($selectedUser['created_date'] ?? '-')); ?></div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="admin-panel admin-table-panel">
                <div class="admin-panel-head">
                    <h2>Registered Users</h2>
                    <span><?php echo intval(count($users)); ?> result(s)</span>
                </div>

                <?php if (count($users) === 0): ?>
                    <div class="buyer-v2-empty">No users found for the selected filter.</div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Date Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <?php
                                    $userId = intval($user['user_id'] ?? 0);
                                    $roleText = strtolower((string)($user['role'] ?? 'buyer'));
                                    $roleBadgeClass = $roleText === 'admin' ? 'status-approved' : 'status-pending';
                                    $nextRole = $roleText === 'admin' ? 'buyer' : 'admin';
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars((string)$userId); ?></td>
                                        <td><?php echo htmlspecialchars((string)($user['full_name'] ?? 'N/A')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($user['email'] ?? 'N/A')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($user['phone'] ?? 'N/A')); ?></td>
                                        <td><span class="status-pill <?php echo $roleBadgeClass; ?>"><?php echo htmlspecialchars(ucfirst($roleText)); ?></span></td>
                                        <td><?php echo htmlspecialchars((string)($user['created_date'] ?? '-')); ?></td>
                                        <td class="admin-actions-cell admin-user-actions-cell">
                                            <a class="table-action" href="<?php echo $baseUrl; ?>/admin/manage_users.php?view=<?php echo urlencode((string)$userId); ?>">View</a>

                                            <form action="<?php echo $baseUrl; ?>/actions/manage_user_action.php" method="POST" class="inline-action-form">
                                                <input type="hidden" name="action_type" value="change_role">
                                                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars((string)$userId); ?>">
                                                <input type="hidden" name="new_role" value="<?php echo htmlspecialchars($nextRole); ?>">
                                                <button type="submit" class="table-action btn-link-action">Change Role</button>
                                            </form>

                                            <form action="<?php echo $baseUrl; ?>/actions/manage_user_action.php" method="POST" class="inline-action-form" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                <input type="hidden" name="action_type" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars((string)$userId); ?>">
                                                <button type="submit" class="table-action btn-link-action delete-action">Delete</button>
                                            </form>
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
