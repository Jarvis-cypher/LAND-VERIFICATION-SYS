<?php
$baseUrl = '/land-verification-system';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirectToUpload(int $requestId, string $type, string $message): void
{
    global $baseUrl;
    $query = 'request_id=' . intval($requestId) . '&' . $type . '=' . urlencode($message);
    header('Location: ' . $baseUrl . '/buyer/upload_documents.php?' . $query);
    exit;
}

function redirectToDashboard(string $message): void
{
    global $baseUrl;
    header('Location: ' . $baseUrl . '/buyer/dashboard.php?error=' . urlencode($message));
    exit;
}

function hasUploadedFile(string $fieldName): bool
{
    return isset($_FILES[$fieldName]) &&
        $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK &&
        is_uploaded_file($_FILES[$fieldName]['tmp_name']);
}

function generateUniqueName(string $extension): string
{
    try {
        $randomPart = bin2hex(random_bytes(8));
    } catch (Exception $e) {
        $randomPart = uniqid('doc_', true);
    }

    return time() . '_' . $randomPart . '.' . $extension;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $baseUrl . '/login.php?error=' . urlencode('Please login first.'));
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'buyer') {
    header('Location: ' . $baseUrl . '/index.php?error=' . urlencode('Buyer access required.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToDashboard('Invalid request method.');
}

$requestId = intval($_POST['request_id'] ?? 0);
if ($requestId <= 0) {
    redirectToDashboard('Invalid request reference.');
}

require __DIR__ . '/../config/db.php';

$connection = null;
if (isset($conn) && $conn instanceof mysqli) {
    $connection = $conn;
} elseif (isset($mysqli) && $mysqli instanceof mysqli) {
    $connection = $mysqli;
} else {
    $fallback = @new mysqli('localhost', 'root', '', 'land_verification_system');
    if (!$fallback->connect_error) {
        $connection = $fallback;
    }
}

if (!$connection) {
    redirectToUpload($requestId, 'error', 'Database connection error.');
}

$buyerId = intval($_SESSION['user_id']);

// Confirm the request belongs to the logged-in buyer.
$requestStmt = $connection->prepare('SELECT id FROM verification_requests WHERE id = ? AND user_id = ? LIMIT 1');
if (!$requestStmt) {
    redirectToUpload($requestId, 'error', 'Could not verify request access.');
}

$requestStmt->bind_param('ii', $requestId, $buyerId);
$requestStmt->execute();
$requestResult = $requestStmt->get_result();
$validRequest = $requestResult ? $requestResult->fetch_assoc() : null;
$requestStmt->close();

if (!$validRequest) {
    redirectToDashboard('Request not found or access denied.');
}

$documentMap = [
    'land_certificate' => [
        'type' => 'Land Certificate',
        'required' => true,
        'folder' => 'land_certificates'
    ],
    'seller_id' => [
        'type' => 'Seller ID',
        'required' => true,
        'folder' => 'seller_ids'
    ],
    'survey_plan' => [
        'type' => 'Survey Plan',
        'required' => true,
        'folder' => 'survey_plans'
    ],
    'ownership_document' => [
        'type' => 'Ownership Document',
        'required' => false,
        'folder' => 'ownership_docs'
    ],
    'additional_file' => [
        'type' => 'Additional File',
        'required' => false,
        'folder' => 'additional_files'
    ],
];

$allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
$maxFileSize = 5 * 1024 * 1024; // 5MB

// Load existing documents for this request.
$existingDocs = [];
$existingStmt = $connection->prepare('SELECT id, document_type, file_path FROM documents WHERE request_id = ?');
if ($existingStmt) {
    $existingStmt->bind_param('i', $requestId);
    $existingStmt->execute();
    $existingResult = $existingStmt->get_result();

    if ($existingResult) {
        while ($row = $existingResult->fetch_assoc()) {
            $existingDocs[$row['document_type']] = $row;
        }
    }

    $existingStmt->close();
}

$validatedUploads = [];

foreach ($documentMap as $fieldName => $config) {
    $docType = $config['type'];
    $isRequired = $config['required'];
    $uploadedNow = hasUploadedFile($fieldName);
    $alreadyExists = isset($existingDocs[$docType]);

    if ($isRequired && !$uploadedNow && !$alreadyExists) {
        redirectToUpload($requestId, 'error', $docType . ' is required.');
    }

    if (!$uploadedNow) {
        continue;
    }

    $file = $_FILES[$fieldName];

    if (intval($file['size']) > $maxFileSize) {
        redirectToUpload($requestId, 'error', $docType . ' exceeds 5MB size limit.');
    }

    $originalName = $file['name'] ?? '';
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        redirectToUpload($requestId, 'error', $docType . ' has an invalid file type.');
    }

    $validatedUploads[] = [
        'field_name' => $fieldName,
        'doc_type' => $docType,
        'folder' => $config['folder'],
        'extension' => $extension,
        'tmp_name' => $file['tmp_name'],
    ];
}

// Save uploaded files and replace existing document rows of same type.
foreach ($validatedUploads as $upload) {
    $docType = $upload['doc_type'];
    $folder = $upload['folder'];

    $targetDir = __DIR__ . '/../uploads/' . $folder . '/';
    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0777, true) && !is_dir($targetDir)) {
            redirectToUpload($requestId, 'error', 'Could not create upload folder for ' . $docType . '.');
        }
    }

    $newFileName = generateUniqueName($upload['extension']);
    $targetFilePath = $targetDir . $newFileName;
    $relativePath = 'uploads/' . $folder . '/' . $newFileName;

    if (!move_uploaded_file($upload['tmp_name'], $targetFilePath)) {
        redirectToUpload($requestId, 'error', 'Could not upload ' . $docType . '.');
    }

    // Simple and reliable approach: replace same document type for this request.
    if (isset($existingDocs[$docType])) {
        $existing = $existingDocs[$docType];

        $updateStmt = $connection->prepare('UPDATE documents SET file_name = ?, file_path = ? WHERE id = ?');
        if (!$updateStmt) {
            redirectToUpload($requestId, 'error', 'Could not update existing ' . $docType . '.');
        }

        $existingId = intval($existing['id']);
        $updateStmt->bind_param('ssi', $newFileName, $relativePath, $existingId);

        if (!$updateStmt->execute()) {
            $updateStmt->close();
            redirectToUpload($requestId, 'error', 'Could not update ' . $docType . '.');
        }

        $updateStmt->close();

        $oldRelativePath = $existing['file_path'] ?? '';
        $oldAbsolutePath = __DIR__ . '/../' . ltrim($oldRelativePath, '/');
        if ($oldRelativePath !== '' && file_exists($oldAbsolutePath)) {
            @unlink($oldAbsolutePath);
        }
    } else {
        $insertStmt = $connection->prepare('INSERT INTO documents (request_id, document_type, file_name, file_path) VALUES (?, ?, ?, ?)');
        if (!$insertStmt) {
            redirectToUpload($requestId, 'error', 'Could not save ' . $docType . '.');
        }

        $insertStmt->bind_param('isss', $requestId, $docType, $newFileName, $relativePath);

        if (!$insertStmt->execute()) {
            $insertStmt->close();
            redirectToUpload($requestId, 'error', 'Could not save ' . $docType . '.');
        }

        $insertStmt->close();
    }
}

header('Location: ' . $baseUrl . '/buyer/request_details.php?id=' . intval($requestId) . '&success=' . urlencode('Documents uploaded successfully'));
exit;
