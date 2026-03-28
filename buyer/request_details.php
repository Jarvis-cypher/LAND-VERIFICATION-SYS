<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireBuyerAccess();

$baseUrl = '/land-verification-system';
$buyerId = intval($_SESSION['user_id'] ?? 0);
$buyerName = $_SESSION['full_name'] ?? 'Buyer';

$requestId = intval($_GET['id'] ?? 0);
if ($requestId <= 0) {
    header('Location: ' . $baseUrl . '/buyer/my_requests.php?error=' . urlencode('Invalid request ID.'));
    exit;
}

$pageTitle = 'Request Details - Land Verification System';
$bodyClass = 'buyer-v2-page buyer-request-details-page';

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

$connection = getDbConnection();
if (!$connection) {
    header('Location: ' . $baseUrl . '/buyer/my_requests.php?error=' . urlencode('Database connection error.'));
    exit;
}

// Fetch request only if it belongs to the logged-in buyer.
$requestStmt = $connection->prepare('SELECT * FROM verification_requests WHERE id = ? AND user_id = ? LIMIT 1');
if (!$requestStmt) {
    $connection->close();
    header('Location: ' . $baseUrl . '/buyer/my_requests.php?error=' . urlencode('Could not load request details.'));
    exit;
}

$requestStmt->bind_param('ii', $requestId, $buyerId);
$requestStmt->execute();
$requestResult = $requestStmt->get_result();
$request = $requestResult ? $requestResult->fetch_assoc() : null;
$requestStmt->close();

if (!$request) {
    $connection->close();
    header('Location: ' . $baseUrl . '/buyer/my_requests.php?error=' . urlencode('Request not found or access denied.'));
    exit;
}

// Fetch uploaded documents for this request.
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

// Fetch latest admin remarks/review for this request.
$latestReview = null;
$reviewStmt = $connection->prepare('SELECT * FROM admin_reviews WHERE request_id = ? ORDER BY reviewed_at DESC LIMIT 1');
if ($reviewStmt) {
    $reviewStmt->bind_param('i', $requestId);
    $reviewStmt->execute();
    $reviewResult = $reviewStmt->get_result();
    $latestReview = $reviewResult ? $reviewResult->fetch_assoc() : null;
    $reviewStmt->close();
}

$connection->close();

$status = $request['status'] ?? 'Pending';
$dateSubmitted = $request['created_at'] ?? ($request['submitted_at'] ?? '-');

$statusClass = 'status-pending';
if (strcasecmp((string)$status, 'Approved') === 0) {
    $statusClass = 'status-approved';
} elseif (in_array((string)$status, ['Suspicious', 'Rejected'], true)) {
    $statusClass = 'status-flagged';
}

$requiredDocTypes = ['Land Certificate', 'Seller ID', 'Survey Plan'];
$allRequiredUploaded = true;
foreach ($requiredDocTypes as $requiredType) {
    if (!isset($documents[$requiredType])) {
        $allRequiredUploaded = false;
        break;
    }
}

$underReview = (strcasecmp((string)$status, 'Under Review') === 0);
$decisionIssued = in_array((string)$status, ['Approved', 'Suspicious', 'Rejected', 'Incomplete'], true);

$docTypes = [
    'Land Certificate',
    'Seller ID',
    'Survey Plan',
    'Ownership Document',
    'Additional File',
];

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

        <section class="buyer-v2-content request-details-content">
            <div class="details-head-row">
                <div>
                    <h1>Request Details</h1>
                    <p>Request ID: <strong><?php echo htmlspecialchars((string)$requestId); ?></strong></p>
                    <p>Date Submitted: <strong><?php echo htmlspecialchars((string)$dateSubmitted); ?></strong></p>
                </div>
                <span class="status-pill <?php echo $statusClass; ?> details-status"><?php echo htmlspecialchars((string)$status); ?></span>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <p class="buyer-v2-alert"><?php echo $errorMessage; ?></p>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <p class="buyer-v2-alert success"><?php echo $successMessage; ?></p>
            <?php endif; ?>

            <article class="form-card-v2">
                <h2>Property Details</h2>
                <div class="details-grid two-col">
                    <div><strong>Plot Reference:</strong> <?php echo htmlspecialchars((string)($request['plot_reference'] ?? 'N/A')); ?></div>
                    <div><strong>Land Certificate Number:</strong> <?php echo htmlspecialchars((string)($request['land_certificate_number'] ?? 'N/A')); ?></div>
                    <div><strong>Property Location:</strong> <?php echo htmlspecialchars((string)($request['property_location'] ?? 'N/A')); ?></div>
                    <div><strong>Property Type:</strong> <?php echo htmlspecialchars((string)($request['property_type'] ?? 'N/A')); ?></div>
                    <div><strong>Land Size:</strong> <?php echo htmlspecialchars((string)($request['land_size'] ?? 'N/A')); ?></div>
                    <div><strong>Description:</strong> <?php echo htmlspecialchars((string)($request['description'] ?? 'N/A')); ?></div>
                </div>
            </article>

            <article class="form-card-v2">
                <h2>Seller Details</h2>
                <div class="details-grid two-col">
                    <div><strong>Seller Full Name:</strong> <?php echo htmlspecialchars((string)($request['seller_full_name'] ?? 'N/A')); ?></div>
                    <div><strong>Seller ID Number:</strong> <?php echo htmlspecialchars((string)($request['seller_id_number'] ?? 'N/A')); ?></div>
                    <div><strong>Seller Phone:</strong> <?php echo htmlspecialchars((string)($request['seller_phone'] ?? 'N/A')); ?></div>
                    <div><strong>Seller Address:</strong> <?php echo htmlspecialchars((string)($request['seller_address'] ?? 'N/A')); ?></div>
                    <div><strong>Relationship to Property:</strong> <?php echo htmlspecialchars((string)($request['relationship_to_property'] ?? 'N/A')); ?></div>
                </div>
            </article>

            <article class="form-card-v2">
                <h2>Uploaded Documents</h2>
                <div class="documents-list">
                    <?php foreach ($docTypes as $docType): ?>
                        <?php $doc = $documents[$docType] ?? null; ?>
                        <div class="doc-item">
                            <span class="doc-title"><?php echo htmlspecialchars($docType); ?></span>
                            <?php if ($doc): ?>
                                <span class="doc-meta uploaded">
                                    <?php echo htmlspecialchars($doc['file_name']); ?>
                                    <a href="<?php echo $baseUrl . '/' . htmlspecialchars($doc['file_path']); ?>" target="_blank" rel="noopener">View</a>
                                </span>
                            <?php else: ?>
                                <span class="doc-meta missing">Missing</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="form-card-v2">
                <h2>Verification Progress</h2>
                <div class="progress-guide">
                    <div class="progress-step done">
                        <span></span>
                        <p>Submitted</p>
                    </div>
                    <div class="progress-step <?php echo $allRequiredUploaded ? 'done' : ''; ?>">
                        <span></span>
                        <p>Documents Uploaded</p>
                    </div>
                    <div class="progress-step <?php echo $underReview ? 'done' : ''; ?>">
                        <span></span>
                        <p>Under Review</p>
                    </div>
                    <div class="progress-step <?php echo $decisionIssued ? 'done' : ''; ?>">
                        <span></span>
                        <p>Decision Issued</p>
                    </div>
                </div>
            </article>

            <article class="form-card-v2">
                <h2>Admin Remarks</h2>
                <?php if ($latestReview): ?>
                    <?php
                    $reviewDecision = $latestReview['decision'] ?? ($latestReview['status'] ?? 'N/A');
                    $reviewRemarks = $latestReview['remarks'] ?? ($latestReview['comment'] ?? 'N/A');
                    $reviewedDate = $latestReview['reviewed_at'] ?? ($latestReview['created_at'] ?? '-');
                    ?>
                    <div class="details-grid single">
                        <div><strong>Latest Decision:</strong> <?php echo htmlspecialchars((string)$reviewDecision); ?></div>
                        <div><strong>Latest Remarks:</strong> <?php echo htmlspecialchars((string)$reviewRemarks); ?></div>
                        <div><strong>Reviewed Date:</strong> <?php echo htmlspecialchars((string)$reviewedDate); ?></div>
                    </div>
                <?php else: ?>
                    <p class="muted">No admin remarks available yet.</p>
                <?php endif; ?>
            </article>

            <div class="form-actions-v2">
                <a href="<?php echo $baseUrl; ?>/buyer/my_requests.php" class="btn action-draft">Back to My Requests</a>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>




