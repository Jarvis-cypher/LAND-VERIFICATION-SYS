<?php
$baseUrl = '/land-verification-system';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirectWithError(string $message): void
{
    global $baseUrl;
    header('Location: ' . $baseUrl . '/buyer/new_request.php?error=' . urlencode($message));
    exit;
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
    redirectWithError('Invalid request method.');
}

require __DIR__ . '/../config/db.php';

$connection = null;
if (isset($conn) && $conn instanceof mysqli) {
    $connection = $conn;
} elseif (isset($mysqli) && $mysqli instanceof mysqli) {
    $connection = $mysqli;
} else {
    // Safe fallback for local XAMPP defaults.
    $fallback = @new mysqli('localhost', 'root', '', 'land_verification_system');
    if (!$fallback->connect_error) {
        $connection = $fallback;
    }
}

if (!$connection) {
    redirectWithError('Database connection error.');
}

$userId = intval($_SESSION['user_id']);

$plotReference = trim($_POST['plot_reference'] ?? '');
$landCertificateNumber = trim($_POST['land_certificate_number'] ?? '');
$propertyLocation = trim($_POST['property_location'] ?? '');
$propertyType = trim($_POST['property_type'] ?? '');
$landSize = trim($_POST['land_size'] ?? '');
$description = trim($_POST['description'] ?? '');
$sellerFullName = trim($_POST['seller_full_name'] ?? '');
$sellerIdNumber = trim($_POST['seller_id_number'] ?? '');
$sellerPhone = trim($_POST['seller_phone'] ?? '');
$sellerAddress = trim($_POST['seller_address'] ?? '');
$relationshipToProperty = trim($_POST['relationship_to_property'] ?? '');
$declaration = $_POST['declaration'] ?? '';

if (
    $plotReference === '' ||
    $propertyLocation === '' ||
    $propertyType === '' ||
    $landSize === '' ||
    $sellerFullName === '' ||
    $sellerPhone === '' ||
    $sellerIdNumber === '' ||
    $declaration === ''
) {
    redirectWithError('Please fill in all required fields and accept the declaration.');
}

$status = 'Pending';

$sql = 'INSERT INTO verification_requests (
    user_id,
    plot_reference,
    land_certificate_number,
    property_location,
    land_size,
    property_type,
    description,
    seller_full_name,
    seller_id_number,
    seller_phone,
    seller_address,
    relationship_to_property,
    status
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

$stmt = $connection->prepare($sql);
if (!$stmt) {
    redirectWithError('Could not prepare request submission.');
}

$stmt->bind_param(
    'issssssssssss',
    $userId,
    $plotReference,
    $landCertificateNumber,
    $propertyLocation,
    $landSize,
    $propertyType,
    $description,
    $sellerFullName,
    $sellerIdNumber,
    $sellerPhone,
    $sellerAddress,
    $relationshipToProperty,
    $status
);

if (!$stmt->execute()) {
    $stmt->close();
    redirectWithError('Could not save verification request. Please try again.');
}

$newRequestId = $stmt->insert_id;
$stmt->close();

header(
    'Location: ' . $baseUrl . '/buyer/upload_documents.php?request_id=' . intval($newRequestId) . '&success=' . urlencode('Request saved successfully. Please upload supporting documents.')
);
exit;
