<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$patient_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($patient_id == 0) {
    header('Location: employee-patientlist.php?type=faculty');
    exit();
}

try {
    // Get employee info from unified patient table
    $patientSql = "SELECT p.*, 
                   ec.full_name as emergency_name,
                   ec.relationship,
                   ec.contact_no as emergency_contact,
                   ec.address as emergency_address
            FROM patient p
            LEFT JOIN emergency_contacts ec ON p.id = ec.patient_id
            WHERE p.id = ? AND p.patient_type = 'employee'";
    
    $stmt = $pdo->prepare($patientSql);
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$patient) {
        $_SESSION['error'] = "Employee not found!";
        header('Location: employee-patientlist.php?type=faculty');
        exit();
    }
    
    // Get medical records
    $medicalSql = "SELECT * FROM medical_records WHERE patient_id = ? ORDER BY created_at DESC";
    $stmt = $pdo->prepare($medicalSql);
    $stmt->execute([$patient_id]);
    $medical_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get dental records
    $dentalSql = "SELECT * FROM dental_records WHERE patient_id = ? ORDER BY created_at DESC";
    $stmt = $pdo->prepare($dentalSql);
    $stmt->execute([$patient_id]);
    $dental_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("View employee error: " . $e->getMessage());
    $_SESSION['error'] = "Error loading employee record!";
    header('Location: employee-patientlist.php?type=faculty');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Employee Record - ESSU Infirmary</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #E8F5E9;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #054d00;
        }
        
        .header h1 {
            color: #054d00;
            font-size: 32px;
        }
        
        .back-btn {
            background-color: #054d00;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .back-btn:hover {
            background-color: #043800;
        }
        
        .section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: bold;
            color: #054d00;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #054d00;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .info-label {
            font-weight: bold;
            color: #054d00;
            display: block;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #333;
        }
        
        .records-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .records-table th,
        .records-table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        
        .records-table th {
            background-color: #054d00;
            color: white;
            font-weight: bold;
        }
        
        .records-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .no-records {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }
        
        .checkbox-display {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #054d00;
            border-radius: 3px;
            margin-right: 8px;
            vertical-align: middle;
            background-color: white;
        }
        
        .checkbox-display.checked {
            background-color: #054d00;
            position: relative;
        }
        
        .checkbox-display.checked::after {
            content: '✓';
            position: absolute;
            color: white;
            font-size: 14px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Employee Medical Record</h1>
            <a href="employee-patientlist.php?type=faculty" class="back-btn">← Back to List</a>
        </div>
        
        <!-- Personal Information -->
        <div class="section">
            <div class="section-title">Personal Information</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Patient ID:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['patient_id'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Employee Number:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['employee_number']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">College/Department:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['college_department']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Full Name:</span>
                    <span class="info-value">
                        <?php echo htmlspecialchars($patient['surname'] . ', ' . $patient['firstname'] . ' ' . $patient['middlename']); ?>
                        <?php echo $patient['suffix'] ? ' ' . htmlspecialchars($patient['suffix']) : ''; ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Age:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['age']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Sex:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['sex']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Civil Status:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['civil_status']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Religion:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['religion'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date of Birth:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['date_of_birth']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Place of Birth:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['place_of_birth'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Contact Number:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['contact_no'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item" style="grid-column: 1 / -1;">
                    <span class="info-label">Address:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['address'] ?? 'N/A'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Emergency Contact -->
        <div class="section">
            <div class="section-title">Emergency Contact</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['emergency_name'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Relationship:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['relationship'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Contact:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['emergency_contact'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item" style="grid-column: 1 / -1;">
                    <span class="info-label">Address:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['emergency_address'] ?? 'N/A'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Medical Records -->
        <div class="section">
            <div class="section-title">Medical Records History</div>
            <?php if (count($medical_records) > 0): ?>
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>Medical ID</th>
                            <th>Date</th>
                            <th>BP</th>
                            <th>HR</th>
                            <th>Temperature</th>
                            <th>BMI</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($medical_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['medical_id'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($record['date']); ?></td>
                                <td><?php echo htmlspecialchars($record['bp'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($record['hr'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($record['temperature'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($record['bmi'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($record['remarks'] ?? 'N/A'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-records">No medical records found.</div>
            <?php endif; ?>
        </div>
        
        <!-- Dental Records -->
        <div class="section">
            <div class="section-title">Dental Records History</div>
            <?php if (count($dental_records) > 0): ?>
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>Dental ID</th>
                            <th>Exam Date</th>
                            <th>Total DMF</th>
                            <th>Treatments</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dental_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['dental_id'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($record['oral_exam_date']); ?></td>
                                <td><?php echo htmlspecialchars($record['total_dmf_teeth']); ?></td>
                                <td>
                                    <?php 
                                    $treatments = [];
                                    if ($record['extraction']) $treatments[] = 'Extraction';
                                    if ($record['oral_prophy']) $treatments[] = 'Oral Prophy';
                                    if ($record['permanent_filling']) $treatments[] = 'Permanent Filling';
                                    if ($record['temporary_filling']) $treatments[] = 'Temporary Filling';
                                    echo htmlspecialchars(implode(', ', $treatments) ?: 'None');
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars($record['remarks'] ?? 'N/A'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-records">No dental records found.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>