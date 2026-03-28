<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireBuyerAccess();

$baseUrl = '/land-verification-system';
$buyerId = intval($_SESSION['user_id'] ?? 0);
$buyerName = $_SESSION['full_name'] ?? 'Buyer';

$requestId = intval($_GET['request_id'] ?? 0);
if ($requestId <= 0) {
    header('Location: ' . $baseUrl . '/buyer/dashboard.php?error=' . urlencode('Invalid request reference.'));
    exit;
}

$pageTitle = 'Upload Documents - Land Verification System';
$bodyClass = 'buyer-v2-page buyer-upload-page';

$errorMessage = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
$successMessage = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';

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
    header('Location: ' . $baseUrl . '/buyer/dashboard.php?error=' . urlencode('Database connection error.'));
    exit;
}

// Confirm this request belongs to the logged-in buyer.
$requestStmt = $connection->prepare('SELECT id, plot_reference, property_location FROM verification_requests WHERE id = ? AND user_id = ? LIMIT 1');
if (!$requestStmt) {
    $connection->close();
    header('Location: ' . $baseUrl . '/buyer/dashboard.php?error=' . urlencode('Could not load request.'));
    exit;
}

$requestStmt->bind_param('ii', $requestId, $buyerId);
$requestStmt->execute();
$requestResult = $requestStmt->get_result();
$requestRow = $requestResult ? $requestResult->fetch_assoc() : null;
$requestStmt->close();

if (!$requestRow) {
    $connection->close();
    header('Location: ' . $baseUrl . '/buyer/dashboard.php?error=' . urlencode('Request not found or access denied.'));
    exit;
}

$documentConfig = [
    'Land Certificate' => [
        'input_name' => 'land_certificate',
        'required' => true,
        'help' => 'Upload the land certificate document (PDF/JPG/PNG, max 5MB).'
    ],
    'Seller ID' => [
        'input_name' => 'seller_id',
        'required' => true,
        'help' => 'Upload a clear seller identification document.'
    ],
    'Survey Plan' => [
        'input_name' => 'survey_plan',
        'required' => true,
        'help' => 'Upload the survey plan document for land boundary verification.'
    ],
    'Ownership Document' => [
        'input_name' => 'ownership_document',
        'required' => false,
        'help' => 'Optional supporting ownership file (if available).'
    ],
    'Additional File' => [
        'input_name' => 'additional_file',
        'required' => false,
        'help' => 'Optional additional file to support your request.'
    ],
];

$existingDocuments = [];
$docsStmt = $connection->prepare('SELECT document_type, file_name, file_path FROM documents WHERE request_id = ?');
if ($docsStmt) {
    $docsStmt->bind_param('i', $requestId);
    $docsStmt->execute();
    $docsResult = $docsStmt->get_result();

    if ($docsResult) {
        while ($docRow = $docsResult->fetch_assoc()) {
            $existingDocuments[$docRow['document_type']] = $docRow;
        }
    }

    $docsStmt->close();
}

$connection->close();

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
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/new_request.php"><i class="fa-regular fa-square-plus"></i><span>New Request</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/my_requests.php"><i class="fa-regular fa-folder-open"></i><span>My Requests</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/reports.php"><i class="fa-regular fa-chart-bar"></i><span>Reports</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </aside>

        <section class="buyer-v2-content">
            <div class="new-request-head">
                <h1>Upload Documents</h1>
                <p class="upload-ref">
                    Request ID: <strong><?php echo htmlspecialchars((string)$requestRow['id']); ?></strong>
                    <?php if (!empty($requestRow['plot_reference'])): ?>
                        | Plot Reference: <strong><?php echo htmlspecialchars($requestRow['plot_reference']); ?></strong>
                    <?php endif; ?>
                </p>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <p class="buyer-v2-alert"><?php echo $errorMessage; ?></p>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <p class="buyer-v2-alert success"><?php echo $successMessage; ?></p>
            <?php endif; ?>

            <div class="request-steps" aria-label="Request Progress Steps">
                <div class="step-item"><span>1</span><p>Property Info</p></div>
                <div class="step-item"><span>2</span><p>Seller Info</p></div>
                <div class="step-item active"><span>3</span><p>Documentation</p></div>
                <div class="step-item"><span>4</span><p>Review</p></div>
            </div>

            <form class="new-request-form" action="../actions/upload_documents_action.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="request_id" value="<?php echo htmlspecialchars((string)$requestId); ?>">

                <?php foreach ($documentConfig as $documentType => $config): ?>
                    <?php
                    $isRequired = $config['required'];
                    $inputName = $config['input_name'];
                    $existingDoc = $existingDocuments[$documentType] ?? null;
                    $statusText = $existingDoc ? 'Uploaded' : 'Missing';
                    $statusClass = $existingDoc ? 'uploaded' : 'missing';
                    ?>
                    <article class="form-card-v2 upload-card">
                        <div class="upload-card-head">
                            <h2><?php echo htmlspecialchars($documentType); ?></h2>
                            <span class="doc-badge <?php echo $isRequired ? 'required' : 'optional'; ?>">
                                <?php echo $isRequired ? 'Required' : 'Optional'; ?>
                            </span>
                        </div>

                        <p class="upload-help"><?php echo htmlspecialchars($config['help']); ?></p>

                        <div class="upload-input-wrap">
                            <input type="file" name="<?php echo htmlspecialchars($inputName); ?>" accept=".pdf,.jpg,.jpeg,.png" <?php echo $isRequired ? '' : ''; ?>>
                        </div>

                        <p class="upload-status <?php echo $statusClass; ?>">
                            Status: <?php echo htmlspecialchars($statusText); ?>
                            <?php if ($existingDoc): ?>
                                | Current File:
                                <a href="<?php echo $baseUrl . '/' . htmlspecialchars($existingDoc['file_path']); ?>" target="_blank" rel="noopener">
                                    <?php echo htmlspecialchars($existingDoc['file_name']); ?>
                                </a>
                            <?php endif; ?>
                        </p>
                    </article>
                <?php endforeach; ?>

                <div class="form-actions-v2">
                    <a href="<?php echo $baseUrl; ?>/buyer/new_request.php" class="btn action-draft">Back</a>
                    <button type="submit" class="btn btn-primary">Submit Documents</button>
                </div>
            </form>
        </section>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>

