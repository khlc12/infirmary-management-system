<?php
// view_patient.php
session_start();
include 'db.php';

// Get patient ID from URL (as string)
$patient_id = isset($_GET['id']) ? trim($_GET['id']) : '';

// Validate patient ID exists and is not empty
if (empty($patient_id)) {
    die("Invalid patient ID. <a href='patientlist.php'>Back to Patient List</a>");
}

// Fetch patient basic information
try {
    $sql = "SELECT 
                p.id,                    -- ADD THIS: Get the numeric ID
                p.patient_id, 
                p.student_number,
                p.section, 
                p.year_level,
                p.surname, 
                p.firstname,
                p.middlename,
                p.suffix,
                p.sex as gender,
                p.age,
                p.civil_status,
                p.religion,
                p.address,
                p.date_of_birth,
                p.place_of_birth,
                p.contact_no,
                p.father_name,
                p.mother_maiden_name,
                p.created_at as appointment_date,
                DATE_FORMAT(p.created_at, '%h:%i%p') as appointment_time,
                c.name as college_name, 
                cr.name as course_name
            FROM patient p
            JOIN college c ON p.college_id = c.college_id
            JOIN course cr ON p.course_id = cr.course_id
            WHERE p.patient_id = :patient_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patient_id, PDO::PARAM_STR);
    $stmt->execute();
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$patient) {
        die("Patient not found with ID: " . htmlspecialchars($patient_id) . ". <a href='patientlist.php'>Back to Patient List</a>");
    }
    
    // Get the numeric ID for medical/dental records lookup
    $numeric_patient_id = $patient['id'];
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Fetch emergency contacts (uses numeric ID)
try {
    $emergency_sql = "SELECT * FROM emergency_contacts WHERE patient_id = :patient_id";
    $emergency_stmt = $pdo->prepare($emergency_sql);
    $emergency_stmt->bindParam(':patient_id', $numeric_patient_id, PDO::PARAM_INT);  // CHANGED: use numeric ID
    $emergency_stmt->execute();
    $emergency_contacts = $emergency_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $emergency_contacts = [];
}

// Fetch medical records (uses numeric ID)
try {
    $medical_sql = "SELECT * FROM medical_records WHERE patient_id = :patient_id ORDER BY date DESC";
    $medical_stmt = $pdo->prepare($medical_sql);
    $medical_stmt->bindParam(':patient_id', $numeric_patient_id, PDO::PARAM_INT);  // CHANGED: use numeric ID
    $medical_stmt->execute();
    $medical_records = $medical_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $medical_records = [];
}

// Fetch dental records (uses numeric ID)
try {
    $dental_sql = "SELECT * FROM dental_records WHERE patient_id = :patient_id ORDER BY date DESC";
    $dental_stmt = $pdo->prepare($dental_sql);
    $dental_stmt->bindParam(':patient_id', $numeric_patient_id, PDO::PARAM_INT);  // CHANGED: use numeric ID
    $dental_stmt->execute();
    $dental_records = $dental_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $dental_records = [];
}

// Function to display boolean values as Yes/No
function displayBoolean($value) {
    return $value ? 'Yes' : 'No';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details - <?php echo htmlspecialchars($patient['firstname'] . ' ' . $patient['surname']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Inter, Arial, sans-serif;
            background-color: #E8F5E9;
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background-color: #054d00;
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .header h1 {
            font-family: Jomhuria, serif;
            font-size: 48px;
            font-weight: 400;
        }
        
        .back-button {
            background-color: #054d00;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 20px;
            text-decoration: none;
            display: inline-block;
        }
        
        .back-button:hover {
            background-color: #043800;
        }
        
        .patient-info {
            padding: 30px;
        }
        
        .section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f9f9f9;
        }
        
        .section h2 {
            color: #054d00;
            margin-bottom: 20px;
            font-family: Jomhuria, serif;
            font-size: 36px;
            border-bottom: 2px solid #054d00;
            padding-bottom: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            margin-bottom: 10px;
        }
        
        .info-label {
            font-weight: bold;
            color: #054d00;
            display: block;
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
            border-bottom: 1px solid #ddd;
        }
        
        .records-table th {
            background-color: #054d00;
            color: white;
        }
        
        .records-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .no-records {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 20px;
        }
        
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid #054d00;
        }
        
        .tab {
            padding: 10px 20px;
            background: #f0f0f0;
            border: none;
            cursor: pointer;
            margin-right: 5px;
            border-radius: 5px 5px 0 0;
        }
        
        .tab.active {
            background: #054d00;
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .medical-conditions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .condition-item {
            padding: 8px;
            background: #e8f5e9;
            border-radius: 5px;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 36px;
            }
            
            .patient-info {
                padding: 15px;
            }
            
            .medical-conditions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <a href="patientlist.php?course=<?php echo urlencode($patient['course_name'] ?? ''); ?>&college=<?php echo urlencode($patient['college_name'] ?? ''); ?>" class="back-button">← Back to Patient List</a>
    
    <div class="container">
        <div class="header">
            <h1>Patient Details</h1>
        </div>
        
        <div class="patient-info">
            <!-- Basic Information Section -->
            <div class="section">
                <h2>Basic Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Patient ID:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['patient_id']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Student Number:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['student_number']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Full Name:</span>
                        <span class="info-value">
                            <?php 
                            $fullName = $patient['firstname'];
                            if (!empty($patient['middlename'])) {
                                $fullName .= ' ' . $patient['middlename'];
                            }
                            $fullName .= ' ' . $patient['surname'];
                            if (!empty($patient['suffix'])) {
                                $fullName .= ' ' . $patient['suffix'];
                            }
                            echo htmlspecialchars($fullName);
                            ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Gender:</span>
                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($patient['gender'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date of Birth:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['date_of_birth'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Age:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['age'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Place of Birth:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['place_of_birth'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Civil Status:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['civil_status'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Religion:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['religion'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">College:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['college_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Course:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['course_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Year Level:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['year_level'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Section:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['section']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Contact Number:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['contact_no'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Address:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['address'] ?? 'N/A'); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Family Information Section -->
            <div class="section">
                <h2>Family Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Father's Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['father_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Mother's Maiden Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['mother_maiden_name'] ?? 'N/A'); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Emergency Contacts Section -->
            <div class="section">
                <h2>Emergency Contacts</h2>
                <?php if (!empty($emergency_contacts)): ?>
                    <table class="records-table">
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Relationship</th>
                                <th>Contact Number</th>
                                <th>Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($emergency_contacts as $contact): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($contact['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($contact['relationship'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($contact['contact_no'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($contact['address'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-records">No emergency contacts found for this patient.</div>
                <?php endif; ?>
            </div>
            
            <!-- Tabs for Medical and Dental Records -->
            <div class="tabs">
                <button class="tab active" onclick="openTab('medical')">Medical Records</button>
                <button class="tab" onclick="openTab('dental')">Dental Records</button>
            </div>
            
            <!-- Medical Records Tab -->
            <!-- Medical Records Tab -->
            <div id="medical" class="tab-content active">
                <div class="section">
                    <h2>Medical Records</h2>
                    <?php if (!empty($medical_records)): ?>
                        <?php foreach ($medical_records as $record): ?>
                            <div style="margin-bottom: 30px; padding: 15px; border: 1px solid #ccc; border-radius: 5px;">
                                <h3 style="color: #054d00; margin-bottom: 15px;">Record Date: <?php echo htmlspecialchars($record['date']); ?></h3>
                                
                                <!-- Past Medical History -->
                                <h4 style="margin: 15px 0 10px 0;">Past Medical History</h4>
                                <div class="medical-conditions">
                                    <div class="condition-item">Hypertension: <?php echo displayBoolean($record['past_hypertension']); ?></div>
                                    <div class="condition-item">Diabetes: <?php echo displayBoolean($record['past_diabetes']); ?></div>
                                    <div class="condition-item">Cardiovascular Disease: <?php echo displayBoolean($record['past_cardiovascular']); ?></div>
                                    <div class="condition-item">Cancer: <?php echo displayBoolean($record['past_cancer']); ?></div>
                                    <div class="condition-item">Thyroid Disease: <?php echo displayBoolean($record['past_thyroid']); ?></div>
                                    <div class="condition-item">Asthma: <?php echo displayBoolean($record['past_asthma']); ?></div>
                                    <div class="condition-item">Operations: <?php echo displayBoolean($record['past_operations']); ?></div>
                                    <div class="condition-item">Allergies: <?php echo displayBoolean($record['past_allergies']); ?></div>
                                </div>
                                
                                <?php if (!empty($record['past_others'])): ?>
                                    <div class="info-item">
                                        <span class="info-label">Other Past Conditions:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['past_others']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Present Illness -->
                                <h4 style="margin: 15px 0 10px 0;">Present Illness</h4>
                                <div class="medical-conditions">
                                    <div class="condition-item">Hypertension: <?php echo displayBoolean($record['present_hypertension']); ?></div>
                                    <div class="condition-item">Diabetes: <?php echo displayBoolean($record['present_diabetes']); ?></div>
                                    <div class="condition-item">Cardiovascular Disease: <?php echo displayBoolean($record['present_cardiovascular']); ?></div>
                                    <div class="condition-item">Cancer: <?php echo displayBoolean($record['present_cancer']); ?></div>
                                    <div class="condition-item">Thyroid Disease: <?php echo displayBoolean($record['present_thyroid']); ?></div>
                                    <div class="condition-item">Asthma: <?php echo displayBoolean($record['present_asthma']); ?></div>
                                    <div class="condition-item">Operations: <?php echo displayBoolean($record['present_operations']); ?></div>
                                    <div class="condition-item">Allergies: <?php echo displayBoolean($record['present_allergies']); ?></div>
                                </div>
                                
                                <?php if (!empty($record['present_others'])): ?>
                                    <div class="info-item">
                                        <span class="info-label">Other Present Conditions:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['present_others']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Family History -->
                                <h4 style="margin: 15px 0 10px 0;">Family History</h4>
                                <div class="medical-conditions">
                                    <div class="condition-item">Hypertension: <?php echo displayBoolean($record['family_hypertension']); ?></div>
                                    <div class="condition-item">Diabetes: <?php echo displayBoolean($record['family_diabetes']); ?></div>
                                    <div class="condition-item">Cardiovascular Disease: <?php echo displayBoolean($record['family_cardiovascular']); ?></div>
                                    <div class="condition-item">Cancer: <?php echo displayBoolean($record['family_cancer']); ?></div>
                                    <div class="condition-item">Thyroid Disease: <?php echo displayBoolean($record['family_thyroid']); ?></div>
                                    <div class="condition-item">Asthma: <?php echo displayBoolean($record['family_asthma']); ?></div>
                                    <div class="condition-item">Allergies: <?php echo displayBoolean($record['family_allergies']); ?></div>
                                </div>
                                
                                <?php if (!empty($record['family_others'])): ?>
                                    <div class="info-item">
                                        <span class="info-label">Other Family History:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['family_others']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Current Medications -->
                                <?php if (!empty($record['current_medications'])): ?>
                                    <div class="info-item" style="margin-top: 15px;">
                                        <span class="info-label">Current Medications:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['current_medications']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Vital Signs -->
                                <h4 style="margin: 20px 0 10px 0;">Vital Signs</h4>
                                <div class="info-grid">
                                    <div class="info-item">
                                        <span class="info-label">Blood Pressure:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['bp'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Heart Rate:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['hr'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Respiratory Rate:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['rr'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Temperature:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['temperature'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Height:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['height'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Weight:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['weight'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">BMI:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['bmi'] ?? 'N/A'); ?></span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($record['remarks'])): ?>
                                    <div class="info-item" style="margin-top: 15px;">
                                        <span class="info-label">Remarks:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['remarks']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($record['signature'])): ?>
                                    <div class="info-item" style="margin-top: 15px;">
                                        <span class="info-label">Signed by:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['signature']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-records">No medical records found for this patient.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Dental Records Tab -->
            <div id="dental" class="tab-content">
                <div class="section">
                    <h2>Dental Records</h2>
                    <?php if (!empty($dental_records)): ?>
                        <?php foreach ($dental_records as $record): ?>
                            <div style="margin-bottom: 30px; padding: 15px; border: 1px solid #ccc; border-radius: 5px;">
                                <h3 style="color: #054d00; margin-bottom: 15px;">Record Date: <?php echo htmlspecialchars($record['date']); ?></h3>
                                
                                <!-- Dental Conditions -->
                                <h4 style="margin: 15px 0 10px 0;">Dental Conditions</h4>
                                <div class="medical-conditions">
                                    <div class="condition-item">Dental Caries: <?php echo displayBoolean($record['dental_caries']); ?></div>
                                    <div class="condition-item">Gingivitis: <?php echo displayBoolean($record['gingivitis']); ?></div>
                                    <div class="condition-item">Debris: <?php echo displayBoolean($record['debris']); ?></div>
                                    <div class="condition-item">Calculus: <?php echo displayBoolean($record['calculus']); ?></div>
                                    <div class="condition-item">Abnormal Growth: <?php echo displayBoolean($record['abnormal_growth']); ?></div>
                                    <div class="condition-item">Cleft Lip: <?php echo displayBoolean($record['cleft_lip']); ?></div>
                                </div>
                                
                                <!-- Dental Statistics -->
                                <h4 style="margin: 20px 0 10px 0;">Dental Statistics</h4>
                                <div class="info-grid">
                                    <div class="info-item">
                                        <span class="info-label">Permanent Teeth Present:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['permanent_teeth_present'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Permanent Sound Teeth:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['permanent_sound_teeth'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Decayed Teeth:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['decayed_teeth'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Missing Teeth:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['missing_teeth'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Filled Teeth:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['filled_teeth'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Total DMF Teeth:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['total_dmf_teeth'] ?? 'N/A'); ?></span>
                                    </div>
                                </div>
                                
                                <!-- Treatments -->
                                <h4 style="margin: 20px 0 10px 0;">Treatments</h4>
                                <div class="medical-conditions">
                                    <div class="condition-item">Extraction: <?php echo displayBoolean($record['extraction']); ?></div>
                                    <div class="condition-item">Oral Prophy: <?php echo displayBoolean($record['oral_prophy']); ?></div>
                                    <div class="condition-item">Permanent Filling: <?php echo displayBoolean($record['permanent_filling']); ?></div>
                                    <div class="condition-item">Temporary Filling: <?php echo displayBoolean($record['temporary_filling']); ?></div>
                                    <div class="condition-item">Sealant: <?php echo displayBoolean($record['sealant']); ?></div>
                                </div>
                                
                                <?php if (!empty($record['remarks'])): ?>
                                    <div class="info-item" style="margin-top: 15px;">
                                        <span class="info-label">Remarks:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['remarks']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($record['attending_dentist'])): ?>
                                    <div class="info-item" style="margin-top: 15px;">
                                        <span class="info-label">Attending Dentist:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['attending_dentist']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($record['follow_up_date'])): ?>
                                    <div class="info-item" style="margin-top: 15px;">
                                        <span class="info-label">Follow-up Date:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($record['follow_up_date']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-records">No dental records found for this patient.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewPatient(patientId) {
            console.log('Patient ID type:', typeof patientId);
            console.log('Patient ID value:', patientId);
            console.log('Patient ID length:', patientId.length);
            
            if (!patientId || patientId === 'undefined' || patientId === '') {
                alert('Error: Patient ID is empty or undefined');
                return;
            }
            
            const url = 'view_patient.php?id=' + patientId;
            console.log('Redirecting to:', url);
            window.location.href = url;
        }


        function openTab(tabName) {
            // Hide all tab contents
            var tabContents = document.getElementsByClassName('tab-content');
            for (var i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }
            
            // Remove active class from all tabs
            var tabs = document.getElementsByClassName('tab');
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove('active');
            }
            
            // Show the selected tab content and mark tab as active
            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>