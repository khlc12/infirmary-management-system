<?php
session_start();
require 'auth_helper.php';
require 'db.php';

// Require login
requireLogin();

// Check appropriate permission
requirePermission('create_medical_records'); // or 'create_dental_records'

// Check for required files
if (!file_exists('auth_helper.php') || !file_exists('db.php')) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Required files missing']);
    exit();
}

require 'auth_helper.php';
require 'db.php';

// Clear any output buffer and set JSON header
ob_end_clean();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Get POST data
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit();
}

$type = $data['type'] ?? '';
$patient_id = $data['patient_id'] ?? 0;

if (empty($type) || empty($patient_id)) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

try {
    // Get patient information
    $stmt = $pdo->prepare("SELECT * FROM patient WHERE id = ?");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$patient) {
        echo json_encode(['success' => false, 'message' => 'Patient not found']);
        exit();
    }
    
    // Build patient name
    $patient_name = $patient['surname'] . ', ' . $patient['firstname'];
    if (!empty($patient['middlename'])) {
        $patient_name .= ' ' . $patient['middlename'];
    }
    
    // Normalize sex field to match ENUM('Male','Female')
    $sex = ucfirst(strtolower($patient['sex'])); // Ensure it's 'Male' or 'Female'
    
    if ($type === 'medical') {
        $exam_date = $data['examination_date'] ?? '';
        $status = $data['status'] ?? '';
        $remarks = $data['remarks'] ?? '';
        
        if (empty($exam_date) || empty($status)) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields for medical certificate']);
            exit();
        }
        
        // Generate certificate number
        $cert_number = 'MC-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Insert medical certificate (matching your schema)
        $stmt = $pdo->prepare("INSERT INTO medical_certificates 
            (certificate_number, patient_id, user_id, patient_name, age, sex, address, examination_date, status, remarks, issued_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([
            $cert_number,
            $patient_id,
            $_SESSION['user_id'],
            $patient_name,
            $patient['age'],
            $sex,
            $patient['address'] ?? '',
            $exam_date,
            $status,
            $remarks
        ]);
        
        $certificate_id = $pdo->lastInsertId();

        // RBAC: Enhanced activity logging
        logUserActivity(
            'issue_medical_certificate',
            "Issued medical certificate #$cert_number for patient: $patient_name (Status: $status)",
            'medical_certificate',
            $certificate_id
        );
        
        echo json_encode([
            'success' => true, 
            'message' => 'Medical certificate created successfully',
            'certificate_id' => $certificate_id,
            'certificate_number' => $cert_number
        ]);
        
    } else if ($type === 'dental') {
        $exam_date = $data['examination_date'] ?? '';
        $treatments = $data['treatments'] ?? [];
        $tooth_numbers = $data['tooth_numbers'] ?? '';
        $other_treatment = $data['other_treatment'] ?? '';
        $remarks = $data['remarks'] ?? '';
        
        if (empty($exam_date) || empty($treatments)) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields for dental certificate']);
            exit();
        }
        
        // Generate certificate number
        $cert_number = 'DC-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Convert treatments array to JSON (matching your schema which uses JSON type)
        $treatments_json = json_encode($treatments);
        
        // Insert dental certificate (matching your schema)
        $stmt = $pdo->prepare("INSERT INTO dental_certificates 
            (certificate_number, patient_id, user_id, patient_name, age, sex, address, examination_date, treatments, tooth_numbers, other_treatment, remarks, issued_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([
            $cert_number,
            $patient_id,
            $_SESSION['user_id'],
            $patient_name,
            $patient['age'],
            $sex,
            $patient['address'] ?? '',
            $exam_date,
            $treatments_json,
            $tooth_numbers,
            $other_treatment,
            $remarks
        ]);
        
        $certificate_id = $pdo->lastInsertId();

        // RBAC: Enhanced activity logging
        $treatments_text = implode(', ', $treatments);
        logUserActivity(
            'issue_dental_certificate',
            "Issued dental certificate #$cert_number for patient: $patient_name (Treatments: $treatments_text)",
            'dental_certificate',
            $certificate_id
        );
        
        echo json_encode([
            'success' => true, 
            'message' => 'Dental certificate created successfully',
            'certificate_id' => $certificate_id,
            'certificate_number' => $cert_number
        ]);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid certificate type']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>