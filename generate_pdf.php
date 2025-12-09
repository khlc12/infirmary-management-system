[file name]: generate_pdf.php
[file content begin]
<?php
session_start();
require 'auth_helper.php';
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$type = $_GET['type'] ?? 'medical';
$id = $_GET['id'] ?? 0;

if ($type == 'medical') {
    $stmt = $pdo->prepare("SELECT * FROM medical_certificates WHERE id = ?");
} else {
    $stmt = $pdo->prepare("SELECT * FROM dental_certificates WHERE id = ?");
}

$stmt->execute([$id]);
$certificate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$certificate) {
    die('Certificate not found!');
}

// Log PDF generation
logActivity($_SESSION['user_id'], 'generate_pdf', 'Generated PDF for ' . $type . ' certificate: ' . $certificate['certificate_number']);

// Redirect to cert_preview.php for printing
header('Location: cert_preview.php?type=' . $type . '&id=' . $id);
exit();
?>
[file content end]