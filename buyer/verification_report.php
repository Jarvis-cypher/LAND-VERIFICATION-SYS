<?php
use Dompdf\Dompdf;
use Dompdf\Options;

require_once __DIR__ . '/../includes/auth_check.php';
requireBuyerAccess();

$baseUrl = '/land-verification-system';
$buyerId = intval($_SESSION['user_id'] ?? 0);
$buyerNameFromSession = $_SESSION['full_name'] ?? 'Buyer';

$requestId = intval($_GET['id'] ?? 0);
if ($requestId <= 0) {
    header('Location: ' . $baseUrl . '/buyer/reports.php?error=' . urlencode('Invalid request ID.'));
    exit;
}

$downloadMode = isset($_GET['download']) && $_GET['download'] === 'pdf';

$pageTitle = 'Verification Report - Land Verification System';
$bodyClass = 'buyer-v2-page verification-report-page';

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
    header('Location: ' . $baseUrl . '/buyer/reports.php?error=' . urlencode('Database connection error.'));
    exit;
}

// 1) Fetch the request and ensure it belongs to logged-in buyer.
$requestStmt = $connection->prepare('SELECT * FROM verification_requests WHERE id = ? AND user_id = ? LIMIT 1');
if (!$requestStmt) {
    $connection->close();
    header('Location: ' . $baseUrl . '/buyer/reports.php?error=' . urlencode('Could not load report request.'));
    exit;
}

$requestStmt->bind_param('ii', $requestId, $buyerId);
$requestStmt->execute();
$requestResult = $requestStmt->get_result();
$request = $requestResult ? $requestResult->fetch_assoc() : null;
$requestStmt->close();

if (!$request) {
    $connection->close();
    header('Location: ' . $baseUrl . '/buyer/reports.php?error=' . urlencode('Request not found or access denied.'));
    exit;
}

// 2) Fetch related documents.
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

// 3) Fetch latest admin review.
$latestReview = null;
$reviewStmt = $connection->prepare('SELECT * FROM admin_reviews WHERE request_id = ? ORDER BY reviewed_at DESC LIMIT 1');
if ($reviewStmt) {
    $reviewStmt->bind_param('i', $requestId);
    $reviewStmt->execute();
    $reviewResult = $reviewStmt->get_result();
    $latestReview = $reviewResult ? $reviewResult->fetch_assoc() : null;
    $reviewStmt->close();
}

// 4) Buyer info (from users table when available).
$buyerInfo = [
    'full_name' => $buyerNameFromSession,
    'email' => 'N/A',
    'phone' => 'N/A',
];

$buyerStmt = $connection->prepare('SELECT full_name, email, phone FROM users WHERE id = ? LIMIT 1');
if ($buyerStmt) {
    $buyerStmt->bind_param('i', $buyerId);
    $buyerStmt->execute();
    $buyerResult = $buyerStmt->get_result();
    $buyerRow = $buyerResult ? $buyerResult->fetch_assoc() : null;

    if ($buyerRow) {
        $buyerInfo['full_name'] = $buyerRow['full_name'] ?? $buyerInfo['full_name'];
        $buyerInfo['email'] = $buyerRow['email'] ?? 'N/A';
        $buyerInfo['phone'] = $buyerRow['phone'] ?? 'N/A';
    }

    $buyerStmt->close();
}

$connection->close();

$status = $request['status'] ?? 'Pending';
$reportDate = date('Y-m-d');
$dateSubmitted = $request['created_at'] ?? ($request['submitted_at'] ?? '-');

$statusClass = 'status-pending';
if (strcasecmp((string)$status, 'Approved') === 0) {
    $statusClass = 'status-approved';
} elseif (in_array((string)$status, ['Suspicious', 'Rejected'], true)) {
    $statusClass = 'status-flagged';
}

$docTypes = [
    'Land Certificate',
    'Seller ID',
    'Survey Plan',
    'Ownership Document',
    'Additional File',
];

// Checklist conditions.
$propertyDetailsComplete =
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
$requestReviewed = ($latestReview !== null);

$recommendation = 'Await final verification before making payment.';
if (strcasecmp((string)$status, 'Approved') === 0) {
    $recommendation = 'Proceed with caution and verify final legal transfer steps.';
} elseif (strcasecmp((string)$status, 'Incomplete') === 0) {
    $recommendation = 'Submit the missing information or documents before continuing.';
} elseif (strcasecmp((string)$status, 'Suspicious') === 0) {
    $recommendation = 'Do not proceed until the inconsistencies are resolved.';
} elseif (strcasecmp((string)$status, 'Rejected') === 0) {
    $recommendation = 'Do not proceed with this transaction.';
}

$reviewDecision = $latestReview['decision'] ?? ($latestReview['status'] ?? 'N/A');
$reviewRemarks = $latestReview['remarks'] ?? ($latestReview['comment'] ?? 'N/A');
$reviewDate = $latestReview['reviewed_at'] ?? ($latestReview['created_at'] ?? '-');

// Build reusable report HTML once for both browser and PDF rendering.
ob_start();
?>
<article class="form-card-v2 report-header-card">
    <div>
        <h1>Verification Report</h1>
        <p>Request ID: <strong><?php echo htmlspecialchars((string)$requestId); ?></strong></p>
        <p>Report Date: <strong><?php echo htmlspecialchars($reportDate); ?></strong></p>
        <p>Date Submitted: <strong><?php echo htmlspecialchars((string)$dateSubmitted); ?></strong></p>
    </div>
    <span class="status-pill <?php echo $statusClass; ?> details-status"><?php echo htmlspecialchars((string)$status); ?></span>
</article>

<article class="form-card-v2">
    <h2>Buyer Information</h2>
    <div class="details-grid two-col">
        <div><strong>Buyer Name:</strong> <?php echo htmlspecialchars((string)$buyerInfo['full_name']); ?></div>
        <div><strong>Buyer Email:</strong> <?php echo htmlspecialchars((string)$buyerInfo['email']); ?></div>
        <div><strong>Buyer Phone:</strong> <?php echo htmlspecialchars((string)$buyerInfo['phone']); ?></div>
    </div>
</article>

<article class="form-card-v2">
    <h2>Property Information</h2>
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
    <h2>Seller Information</h2>
    <div class="details-grid two-col">
        <div><strong>Seller Full Name:</strong> <?php echo htmlspecialchars((string)($request['seller_full_name'] ?? 'N/A')); ?></div>
        <div><strong>Seller ID Number:</strong> <?php echo htmlspecialchars((string)($request['seller_id_number'] ?? 'N/A')); ?></div>
        <div><strong>Seller Phone:</strong> <?php echo htmlspecialchars((string)($request['seller_phone'] ?? 'N/A')); ?></div>
        <div><strong>Seller Address:</strong> <?php echo htmlspecialchars((string)($request['seller_address'] ?? 'N/A')); ?></div>
        <div><strong>Relationship to Property:</strong> <?php echo htmlspecialchars((string)($request['relationship_to_property'] ?? 'N/A')); ?></div>
    </div>
</article>

<article class="form-card-v2">
    <h2>Document Summary</h2>
    <div class="documents-list">
        <?php foreach ($docTypes as $docType): ?>
            <?php $doc = $documents[$docType] ?? null; ?>
            <div class="doc-item">
                <span class="doc-title"><?php echo htmlspecialchars($docType); ?></span>
                <?php if ($doc): ?>
                    <span class="doc-meta uploaded">
                        Uploaded - <?php echo htmlspecialchars((string)$doc['file_name']); ?>
                    </span>
                <?php else: ?>
                    <span class="doc-meta missing">Missing</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</article>

<article class="form-card-v2">
    <h2>Verification Checklist</h2>
    <ul class="report-checklist">
        <li class="<?php echo $propertyDetailsComplete ? 'ok' : 'no'; ?>">Property details complete</li>
        <li class="<?php echo $sellerInfoComplete ? 'ok' : 'no'; ?>">Seller information complete</li>
        <li class="<?php echo $landCertificateUploaded ? 'ok' : 'no'; ?>">Land certificate uploaded</li>
        <li class="<?php echo $sellerIdUploaded ? 'ok' : 'no'; ?>">Seller ID uploaded</li>
        <li class="<?php echo $surveyPlanUploaded ? 'ok' : 'no'; ?>">Survey plan uploaded</li>
        <li class="<?php echo $ownershipDocumentUploaded ? 'ok' : 'no'; ?>">Supporting ownership document uploaded or missing</li>
        <li class="<?php echo $requestReviewed ? 'ok' : 'no'; ?>">Request reviewed</li>
    </ul>
</article>

<article class="form-card-v2">
    <h2>Admin Review / Remarks</h2>
    <?php if ($latestReview): ?>
        <div class="details-grid single">
            <div><strong>Decision:</strong> <?php echo htmlspecialchars((string)$reviewDecision); ?></div>
            <div><strong>Remarks:</strong> <?php echo htmlspecialchars((string)$reviewRemarks); ?></div>
            <div><strong>Reviewed Date:</strong> <?php echo htmlspecialchars((string)$reviewDate); ?></div>
        </div>
    <?php else: ?>
        <p class="muted">This request has not been reviewed yet.</p>
    <?php endif; ?>
</article>

<article class="form-card-v2 recommendation-box">
    <h2>Recommendation</h2>
    <p><?php echo htmlspecialchars($recommendation); ?></p>
</article>
<?php
$reportHtml = ob_get_clean();

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
$dompdfAvailable = false;

if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
    $dompdfAvailable = class_exists(Dompdf::class);
}

if ($downloadMode) {
    if (!$dompdfAvailable) {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<h3>Dompdf not found.</h3>';
        echo '<p>Please install it in project root with: <code>composer require dompdf/dompdf</code></p>';
        echo '<p><a href="' . htmlspecialchars($baseUrl . '/buyer/verification_report.php?id=' . $requestId) . '">Back to Report</a></p>';
        exit;
    }

    $pdfStyles = '
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #111827; }
        .form-card-v2 { border: 1px solid #E5E7EB; border-radius: 10px; padding: 12px; margin-bottom: 10px; }
        h1, h2 { color: #0F172A; margin: 0 0 8px 0; }
        h1 { font-size: 18px; }
        h2 { font-size: 14px; }
        p { margin: 0 0 6px 0; }
        .details-grid { width: 100%; }
        .details-grid div { border: 1px solid #E5E7EB; background: #F8FAFC; border-radius: 8px; padding: 8px; margin-bottom: 6px; }
        .documents-list .doc-item { border: 1px solid #E5E7EB; border-radius: 8px; padding: 8px; margin-bottom: 6px; }
        .report-checklist { padding-left: 18px; margin: 0; }
        .report-checklist li { margin-bottom: 4px; }
        .status-pill { font-weight: bold; }
        .recommendation-box { border-left: 4px solid #0EA5A4; }
    ';

    $pdfDocument = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>' . $pdfStyles . '</style></head><body>' . $reportHtml . '</body></html>';

    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', false);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($pdfDocument, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $dompdf->stream('verification_report_' . $requestId . '.pdf', ['Attachment' => true]);
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<header class="buyer-v2-topbar no-print">
    <div class="container buyer-v2-topbar-inner">
        <div class="buyer-v2-brand">
            <span class="brand-icon"><i class="fa-solid fa-shield-halved"></i></span>
            <span>LandVerify</span>
        </div>

        <nav class="buyer-v2-topnav" aria-label="Top Navigation">
            <a href="<?php echo $baseUrl; ?>/buyer/dashboard.php">Dashboard</a>
            <a href="<?php echo $baseUrl; ?>/buyer/my_requests.php">Requests</a>
            <a href="<?php echo $baseUrl; ?>/buyer/reports.php" class="active">Reports</a>
        </nav>

        <div class="buyer-v2-user">
            <span class="initials"><?php echo htmlspecialchars(strtoupper(substr((string)$buyerInfo['full_name'], 0, 1))); ?></span>
            <span class="name"><?php echo htmlspecialchars((string)$buyerInfo['full_name']); ?></span>
        </div>
    </div>
</header>

<main class="buyer-v2-main">
    <div class="container buyer-v2-layout">
        <aside class="buyer-v2-sidebar no-print">
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/new_request.php"><i class="fa-regular fa-square-plus"></i><span>New Request</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/my_requests.php"><i class="fa-regular fa-folder-open"></i><span>My Requests</span></a>
            <a class="item active" href="<?php echo $baseUrl; ?>/buyer/reports.php"><i class="fa-regular fa-chart-bar"></i><span>Reports</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </aside>

        <section class="buyer-v2-content report-content">
            <?php echo $reportHtml; ?>

            <div class="form-actions-v2 no-print">
                <a href="<?php echo $baseUrl; ?>/buyer/reports.php" class="btn action-draft">Back to Reports</a>
                <button type="button" class="btn btn-primary" onclick="window.print()">Print Report</button>
                <a href="<?php echo $baseUrl; ?>/buyer/verification_report.php?id=<?php echo urlencode((string)$requestId); ?>&download=pdf" class="btn action-draft">Download PDF</a>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>




