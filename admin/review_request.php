<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireAdminAccess();

$baseUrl = '/land-verification-system';
$adminName = $_SESSION['full_name'] ?? 'Admin';

$requestId = intval($_GET['id'] ?? 0);
if ($requestId <= 0) {
    header('Location: ' . $baseUrl . '/admin/all_requests.php?error=' . urlencode('Invalid request ID.'));
    exit;
}

$pageTitle = 'Review Request - Land Verification System';
$bodyClass = 'admin-dashboard-page admin-review-request-page';

$successMessage = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$errorMessage = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';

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
    header('Location: ' . $baseUrl . '/admin/all_requests.php?error=' . urlencode('Database connection error.'));
    exit;
}

$requestColumns = getTableColumns($connection, 'verification_requests');
$reviewColumns = getTableColumns($connection, 'admin_reviews');

$requestIdColumn = pickColumn($requestColumns, ['id', 'request_id']) ?? 'id';
$requestDateColumn = pickColumn($requestColumns, ['created_at', 'submitted_at', 'date_submitted', 'request_date']);
$requestDescriptionColumn = pickColumn($requestColumns, ['description', 'property_description']);
$reviewDecisionColumn = pickColumn($reviewColumns, ['decision', 'status']);
$reviewRemarksColumn = pickColumn($reviewColumns, ['remarks', 'comment', 'notes']);
$reviewDateColumn = pickColumn($reviewColumns, ['reviewed_at', 'created_at', 'updated_at']);

$requestDateSelect = $requestDateColumn ? "vr.`$requestDateColumn` AS submitted_date" : "'' AS submitted_date";

$sql = "
    SELECT
        vr.*, 
        $requestDateSelect,
        u.full_name AS buyer_name,
        u.email AS buyer_email,
        u.phone AS buyer_phone
    FROM verification_requests vr
    LEFT JOIN users u ON u.id = vr.user_id
    WHERE vr.`$requestIdColumn` = ?
    LIMIT 1
";

$stmt = $connection->prepare($sql);
if (!$stmt) {
    $connection->close();
    header('Location: ' . $baseUrl . '/admin/all_requests.php?error=' . urlencode('Could not load request.'));
    exit;
}

$stmt->bind_param('i', $requestId);
$stmt->execute();
$result = $stmt->get_result();
$request = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$request) {
    $connection->close();
    header('Location: ' . $baseUrl . '/admin/all_requests.php?error=' . urlencode('Request not found.'));
    exit;
}

$documents = [];
$docsStmt = $connection->prepare('SELECT document_type, file_name, file_path FROM documents WHERE request_id = ?');
if ($docsStmt) {
    $docsStmt->bind_param('i', $requestId);
    $docsStmt->execute();
    $docsResult = $docsStmt->get_result();

    if ($docsResult) {
        while ($docRow = $docsResult->fetch_assoc()) {
            $documents[$docRow['document_type']] = $docRow;
        }
    }

    $docsStmt->close();
}

$latestReview = null;
if ($reviewDecisionColumn !== null || $reviewRemarksColumn !== null || $reviewDateColumn !== null) {
    $decisionSelect = $reviewDecisionColumn ? "`$reviewDecisionColumn` AS review_decision" : "'' AS review_decision";
    $remarksSelect = $reviewRemarksColumn ? "`$reviewRemarksColumn` AS review_remarks" : "'' AS review_remarks";
    $dateSelect = $reviewDateColumn ? "`$reviewDateColumn` AS review_date" : "'' AS review_date";
    $orderColumn = $reviewDateColumn ?? 'id';

    $reviewSql = "
        SELECT $decisionSelect, $remarksSelect, $dateSelect
        FROM admin_reviews
        WHERE request_id = ?
        ORDER BY `$orderColumn` DESC, id DESC
        LIMIT 1
    ";
    $reviewStmt = $connection->prepare($reviewSql);
    if ($reviewStmt) {
        $reviewStmt->bind_param('i', $requestId);
        $reviewStmt->execute();
        $reviewResult = $reviewStmt->get_result();
        $latestReview = $reviewResult ? $reviewResult->fetch_assoc() : null;
        $reviewStmt->close();
    }
}

$connection->close();

$docTypes = [
    'Land Certificate',
    'Seller ID',
    'Survey Plan',
    'Ownership Document',
    'Additional File',
];

$propertyInfoComplete =
    trim((string)($request['plot_reference'] ?? '')) !== '' &&
    trim((string)($request['property_location'] ?? '')) !== '' &&
    trim((string)($request['property_type'] ?? '')) !== '' &&
    trim((string)($request['land_size'] ?? '')) !== '';

$sellerInfoComplete =
    trim((string)($request['seller_full_name'] ?? '')) !== '' &&
    trim((string)($request['seller_phone'] ?? '')) !== '' &&
    trim((string)($request['seller_id_number'] ?? '')) !== '';

$landCertificateUploaded = isset($documents['Land Certificate']);
$sellerIdUploaded = isset($documents['Seller ID']);
$surveyPlanUploaded = isset($documents['Survey Plan']);
$ownershipDocumentUploaded = isset($documents['Ownership Document']);

$statusText = $request['status'] ?? 'Pending';
$statusClass = 'status-pending';
if (strcasecmp((string)$statusText, 'Approved') === 0) {
    $statusClass = 'status-approved';
} elseif (in_array((string)$statusText, ['Suspicious', 'Rejected'], true)) {
    $statusClass = 'status-flagged';
}

$adminInitial = strtoupper(substr($adminName, 0, 1));
$existingRemarks = $latestReview['review_remarks'] ?? '';
$descriptionValue = $requestDescriptionColumn !== null ? ($request[$requestDescriptionColumn] ?? 'N/A') : 'N/A';

include __DIR__ . '/../includes/header.php';
?>

<header class="admin-topbar">
    <div class="container admin-topbar-inner">
        <div class="admin-title-block">
            <p class="admin-eyebrow">Pre-Purchase Land Verification System</p>
            <h1>Review Request</h1>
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
            <a class="item active" href="<?php echo $baseUrl; ?>/admin/review_request.php?id=<?php echo urlencode((string)$requestId); ?>">
                <i class="fa-regular fa-pen-to-square"></i><span>Review Requests</span>
            </a>
            <a class="item" href="<?php echo $baseUrl; ?>/admin/manage_users.php">
                <i class="fa-regular fa-user"></i><span>Users</span>
            </a>
            <a class="item" href="<?php echo $baseUrl; ?>/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
            </a>
        </aside>

        <section class="admin-content review-request-content">
            <div class="details-head-row admin-review-head">
                <div>
                    <h1>Review Request</h1>
                    <p>Request ID: <strong><?php echo htmlspecialchars((string)$requestId); ?></strong></p>
                    <p>Date Submitted: <strong><?php echo htmlspecialchars((string)($request['submitted_date'] ?? '-')); ?></strong></p>
                </div>
                <span class="status-pill <?php echo $statusClass; ?> details-status"><?php echo htmlspecialchars((string)$statusText); ?></span>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <p class="admin-alert"><?php echo $errorMessage; ?></p>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <p class="buyer-v2-alert success"><?php echo $successMessage; ?></p>
            <?php endif; ?>

            <form action="../actions/review_request_action.php" method="POST" id="reviewForm">
                <input type="hidden" name="request_id" value="<?php echo htmlspecialchars((string)$requestId); ?>">
                <input type="hidden" name="decision" id="decisionInput" value="">

                <div class="admin-review-layout">
                    <div class="admin-review-main">
                        <article class="admin-panel">
                            <div class="admin-panel-head">
                                <h2>Property Details</h2>
                            </div>
                            <div class="details-grid two-col">
                                <div><strong>Plot Reference:</strong> <?php echo htmlspecialchars((string)($request['plot_reference'] ?? 'N/A')); ?></div>
                                <div><strong>Land Certificate Number:</strong> <?php echo htmlspecialchars((string)($request['land_certificate_number'] ?? 'N/A')); ?></div>
                                <div><strong>Property Location:</strong> <?php echo htmlspecialchars((string)($request['property_location'] ?? 'N/A')); ?></div>
                                <div><strong>Property Type:</strong> <?php echo htmlspecialchars((string)($request['property_type'] ?? 'N/A')); ?></div>
                                <div><strong>Land Size:</strong> <?php echo htmlspecialchars((string)($request['land_size'] ?? 'N/A')); ?></div>
                                <div><strong>Description:</strong> <?php echo htmlspecialchars((string)$descriptionValue); ?></div>
                            </div>
                        </article>

                        <article class="admin-panel">
                            <div class="admin-panel-head">
                                <h2>Seller Details</h2>
                            </div>
                            <div class="details-grid two-col">
                                <div><strong>Seller Full Name:</strong> <?php echo htmlspecialchars((string)($request['seller_full_name'] ?? 'N/A')); ?></div>
                                <div><strong>Seller ID Number:</strong> <?php echo htmlspecialchars((string)($request['seller_id_number'] ?? 'N/A')); ?></div>
                                <div><strong>Seller Phone:</strong> <?php echo htmlspecialchars((string)($request['seller_phone'] ?? 'N/A')); ?></div>
                                <div><strong>Seller Address:</strong> <?php echo htmlspecialchars((string)($request['seller_address'] ?? 'N/A')); ?></div>
                                <div><strong>Relationship to Property:</strong> <?php echo htmlspecialchars((string)($request['relationship_to_property'] ?? 'N/A')); ?></div>
                                <div><strong>Buyer Name:</strong> <?php echo htmlspecialchars((string)($request['buyer_name'] ?? 'N/A')); ?></div>
                            </div>
                        </article>

                        <article class="admin-panel">
                            <div class="admin-panel-head">
                                <h2>Admin Remarks</h2>
                                <?php if ($latestReview): ?>
                                    <span>Latest decision: <?php echo htmlspecialchars((string)($latestReview['review_decision'] ?? 'N/A')); ?></span>
                                <?php endif; ?>
                            </div>

                            <?php if ($latestReview && !empty($latestReview['review_date'])): ?>
                                <p class="review-note">Last reviewed on <?php echo htmlspecialchars((string)$latestReview['review_date']); ?></p>
                            <?php endif; ?>

                            <div class="field-group">
                                <label for="remarks">Remarks</label>
                                <textarea id="remarks" name="remarks" rows="6" placeholder="Enter your review remarks here..." class="review-textarea"><?php echo htmlspecialchars((string)$existingRemarks); ?></textarea>
                            </div>
                        </article>
                    </div>

                    <aside class="admin-review-side">
                        <article class="admin-panel">
                            <div class="admin-panel-head">
                                <h2>Uploaded Documents</h2>
                            </div>
                            <div class="documents-list">
                                <?php foreach ($docTypes as $docType): ?>
                                    <?php $doc = $documents[$docType] ?? null; ?>
                                    <div class="doc-item admin-doc-item">
                                        <span class="doc-title"><?php echo htmlspecialchars($docType); ?></span>
                                        <?php if ($doc): ?>
                                            <div class="doc-meta uploaded admin-doc-actions">
                                                <span><?php echo htmlspecialchars((string)$doc['file_name']); ?></span>
                                                <a href="<?php echo $baseUrl . '/' . htmlspecialchars((string)$doc['file_path']); ?>" target="_blank" rel="noopener">View</a>
                                                <a href="<?php echo $baseUrl . '/' . htmlspecialchars((string)$doc['file_path']); ?>" download>Download</a>
                                            </div>
                                        <?php else: ?>
                                            <span class="doc-meta missing">Missing</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </article>

                        <article class="admin-panel">
                            <div class="admin-panel-head">
                                <h2>Checklist Summary</h2>
                            </div>
                            <ul class="report-checklist admin-checklist">
                                <li class="<?php echo $propertyInfoComplete ? 'ok' : 'no'; ?>">Property information complete</li>
                                <li class="<?php echo $sellerInfoComplete ? 'ok' : 'no'; ?>">Seller information complete</li>
                                <li class="<?php echo $landCertificateUploaded ? 'ok' : 'no'; ?>">Land certificate uploaded</li>
                                <li class="<?php echo $sellerIdUploaded ? 'ok' : 'no'; ?>">Seller ID uploaded</li>
                                <li class="<?php echo $surveyPlanUploaded ? 'ok' : 'no'; ?>">Survey plan uploaded</li>
                                <li class="<?php echo $ownershipDocumentUploaded ? 'ok' : 'no'; ?>">Supporting document uploaded or missing</li>
                                <li class="manual">Document information consistent</li>
                            </ul>
                        </article>
                    </aside>
                </div>

                <div class="admin-review-actions">
                    <button type="button" class="btn admin-action-btn approve-btn" onclick="submitReviewDecision('Approved')">Approve</button>
                    <button type="button" class="btn admin-action-btn incomplete-btn" onclick="submitReviewDecision('Incomplete')">Mark Incomplete</button>
                    <button type="button" class="btn admin-action-btn suspicious-btn" onclick="submitReviewDecision('Suspicious')">Flag Suspicious</button>
                    <button type="button" class="btn admin-action-btn reject-btn" onclick="submitReviewDecision('Rejected')">Reject</button>
                </div>
            </form>
        </section>
    </div>
</main>

<script>
function submitReviewDecision(decision) {
    var decisionInput = document.getElementById('decisionInput');
    var form = document.getElementById('reviewForm');

    if (!decisionInput || !form) {
        return;
    }

    decisionInput.value = decision;
    form.submit();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
