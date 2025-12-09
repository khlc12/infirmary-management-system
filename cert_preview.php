<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get parameters
$type = $_GET['type'] ?? 'medical';
$id = $_GET['id'] ?? 0;
$preview = $_GET['preview'] ?? false;

// Initialize variables
$patient_name = '';
$age = '';
$sex = '';
$address = '';
$examination_date = date('Y-m-d');
$status = '';
$remarks = '';
$treatments = [];
$tooth_numbers = '';
$other_treatment = '';

if ($id && !$preview) {
    // Get certificate from database
    if ($type == 'medical') {
        $stmt = $pdo->prepare("SELECT * FROM medical_certificates WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM dental_certificates WHERE id = ?");
    }
    $stmt->execute([$id]);
    $certificate = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($certificate) {
        $patient_name = $certificate['patient_name'];
        $age = $certificate['age'];
        $sex = $certificate['sex'];
        $address = $certificate['address'];
        $examination_date = $certificate['examination_date'];
        $remarks = $certificate['remarks'] ?? '';
        
        if ($type == 'medical') {
            $status = $certificate['status'] ?? '';
        } else {
            // Dental certificate - treatments are stored as comma-separated string
            $treatments_str = $certificate['treatments'] ?? '';
            $treatments = $treatments_str ? explode(', ', $treatments_str) : [];
            $tooth_numbers = $certificate['tooth_numbers'] ?? '';
            $other_treatment = $certificate['other_treatment'] ?? '';
        }
    }
} else {
    // Get data from GET parameters for preview
    $patient_name = $_GET['patient_name'] ?? '';
    $age = $_GET['age'] ?? '';
    $sex = $_GET['sex'] ?? '';
    $address = $_GET['address'] ?? '';
    $examination_date = $_GET['exam_date'] ?? date('Y-m-d');
    $remarks = $_GET['remarks'] ?? '';

    if ($type == 'medical') {
        $status = $_GET['status'] ?? 'Fit';
    } else {
        // Get dental treatments if available
        $treatments_str = $_GET['treatments'] ?? '';
        $treatments = $treatments_str ? explode(',', $treatments_str) : [];
        $tooth_numbers = $_GET['tooth_numbers'] ?? '';
        $other_treatment = $_GET['other_treatment'] ?? '';
    }
}

// Normalize sex field to M/F format if needed
if (strtolower($sex) === 'male') {
    $sex = 'M';
} elseif (strtolower($sex) === 'female') {
    $sex = 'F';
}

// Set default values if empty
$patient_name = $patient_name ?: '________________';
$age = $age ?: '______';
$sex = $sex ?: 'M/F';
$address = $address ?: '________________';
$examination_date = $examination_date ?: date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ucfirst($type) ?> Certificate Preview - ESSU Infirmary</title>
    <style>
        body {
            font-family: 'Times New Roman', serif;
            margin: 0;
            padding: 20px;
            background: white;
            line-height: 1.4;
        }
        .certificate-preview {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px;
            position: relative;
            border: 2px solid #000;
        }
        .university-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px double #000;
            padding-bottom: 20px;
        }
        .university-name {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
            line-height: 1.2;
        }
        .university-subtitle {
            font-size: 12px;
            margin: 5px 0;
            letter-spacing: 1px;
        }
        .infirmary-title {
            font-size: 16px;
            font-weight: bold;
            margin: 15px 0 10px 0;
            text-transform: uppercase;
        }
        .certificate-title {
            font-size: 14px;
            font-weight: bold;
            margin: 10px 0;
            text-transform: uppercase;
        }
        .certificate-body {
            margin: 30px 0;
            font-size: 14px;
        }
        .underline-field {
            text-decoration: underline;
            font-weight: bold;
            display: inline-block;
            min-width: 150px;
            text-align: center;
            margin: 0 5px;
        }
        .status-section {
            margin: 20px 0;
            padding-left: 20px;
        }
        .signature-area {
            margin-top: 80px;
            text-align: right;
            padding-right: 100px;
        }
        .doctor-name {
            font-weight: bold;
            margin-top: 60px;
            border-top: 1px solid #000;
            padding-top: 5px;
            display: inline-block;
            width: 250px;
        }
        .license-number {
            margin-top: 5px;
            font-size: 12px;
        }
        .footer {
            margin-top: 60px;
            font-size: 12px;
            text-align: center;
            border-top: 1px solid #000;
            padding-top: 10px;
        }
        .btn-print {
            background: #054d00;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 20px 0;
            font-family: Arial, sans-serif;
        }
        .treatment-list {
            margin: 20px 0;
            padding-left: 40px;
        }
        .treatment-item {
            margin-bottom: 12px;
            line-height: 1.8;
        }
        .treatment-item strong {
            display: inline-block;
            width: 25px;
        }
        .treatment-details {
            display: inline;
        }
        .patient-info-line {
            text-align: center;
            margin: 25px 0;
        }
        .patient-name {
            text-decoration: underline;
            font-weight: bold;
            display: inline-block;
            min-width: 200px;
            text-align: center;
        }
        @media print {
            .btn-print {
                display: none;
            }
            body {
                padding: 0;
            }
            .certificate-preview {
                padding: 30px;
                border: none;
            }
        }
    </style>
</head>
<body>
    
    <div class="certificate-preview">
        <!-- Medical Certificate -->
        <?php if ($type == 'medical'): ?>
            <div class="university-header">
                <p class="university-name">EASTERN SAMAR<br>STATE UNIVERSITY</p>
                <p class="university-subtitle">Excellence · Accountability · Service</p>
                <p class="infirmary-title">UNIVERSITY INFIRMARY</p>
                <p class="certificate-title">MEDICAL EXAMINATION</p>
            </div>
            
            <div class="certificate-body">
                <p style="text-align: justify; line-height: 1.8;">
                    <strong style="display: block; text-align: center; margin-bottom: 15px;">TO WHOM IT MAY CONCERN:</strong>
                </p>
                
                <p style="text-align: justify; line-height: 1.8; text-indent: 50px;">
                    This is to certify that 
                    <strong><u><?= htmlspecialchars($patient_name) ?></u></strong>, 
                    <?= htmlspecialchars($sex) ?>, <?= htmlspecialchars($age) ?> years of age, 
                    of <u><?= htmlspecialchars($address) ?></u> 
                    was physically examined on <strong><?= date('F j, Y', strtotime($examination_date)) ?></strong>.
                </p>
                
                <div class="status-section">
                    <p style="text-indent: 50px;">
                        <strong>RESULT:</strong> The above-named person is found to be 
                        <strong style="font-size: 16px; text-decoration: underline;"><?= htmlspecialchars($status ?: 'Fit') ?></strong> 
                        at the time of examination.
                    </p>
                    <?php if (!empty($remarks)): ?>
                        <p style="text-indent: 50px;">
                            <strong>Remarks:</strong> <?= htmlspecialchars($remarks) ?>
                        </p>
                    <?php endif; ?>
                </div>
                
                <p style="text-align: justify; line-height: 1.8; text-indent: 50px; margin-top: 20px;">
                    This certification is issued upon the request of the above-named person 
                    for whatever legal purpose it may serve.
                </p>
            </div>
            
            <div class="signature-area">
                <p>Examined by:</p>
                <div class="doctor-name">RANCE TABALE CAMPOMANES, MD</div>
                <p>University Physician</p>
                <p class="license-number">Lic.# 019474</p>
            </div>
            
            <div class="footer">
                <p>OR# ______________</p>
                <p>ESSU-MEDS-INF-114 | Version 2</p>
                <p>Effectivity Date: March 15, 2024</p>
            </div>

        <!-- Dental Certificate -->
        <?php else: ?>
            <div class="university-header">
                <p class="university-name">EASTERN SAMAR<br>STATE UNIVERSITY</p>
                <p class="university-subtitle">Excellence · Accountability · Service</p>
                <p class="infirmary-title">UNIVERSITY INFIRMARY</p>
                <p class="certificate-title">DENTAL CERTIFICATE</p>
            </div>
            
            <div class="certificate-body">
                <p style="text-align: justify; line-height: 1.8;">
                    <strong style="display: block; text-align: center; margin-bottom: 15px;">TO WHOM IT MAY CONCERN:</strong>
                </p>
                
                <p style="text-align: justify; line-height: 1.8; text-indent: 50px;">
                    This is to certify that 
                    <strong><u><?= htmlspecialchars($patient_name) ?></u></strong>, 
                    <?= htmlspecialchars($sex) ?>, <?= htmlspecialchars($age) ?> years of age, 
                    of <u><?= htmlspecialchars($address) ?></u> 
                    has undergone dental treatment on <strong><?= date('F j, Y', strtotime($examination_date)) ?></strong>.
                </p>
                
                <p style="margin-top: 25px;"><strong>Treatment/s performed:</strong></p>
                
                <div class="treatment-list">
                    <?php 
                    // Display only selected treatments
                    if (!empty($treatments)) {
                        $treatment_count = 0;
                        foreach ($treatments as $treatment) {
                            // Remove quotes and trim
                            $treatment = trim(str_replace(['"', "'"], '', $treatment));
                            if (!empty($treatment)):
                                $treatment_count++;
                                
                                // Clean up the treatment text - remove backslashes
                                $clean_treatment = str_replace('\\/', '/', $treatment);
                    ?>
                                <div class="treatment-item">
                                    <span class="treatment-details">
                                        <strong><?= $treatment_count ?>.</strong> [<?= htmlspecialchars($clean_treatment) ?>]
                                        <?php if ((strpos($clean_treatment, 'Restoration') !== false || strpos($clean_treatment, 'Extraction') !== false) && !empty($tooth_numbers)): ?>
                                            <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Tooth # <?= htmlspecialchars($tooth_numbers) ?>
                                        <?php endif; ?>
                                        <?php if (strpos($clean_treatment, 'Others') !== false && !empty($other_treatment)): ?>
                                            <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Specify: <?= htmlspecialchars($other_treatment) ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                    <?php 
                            endif;
                        }
                        
                        if ($treatment_count == 0) {
                            echo '<p style="margin-left: 20px; color: #666; font-style: italic;">No treatments performed</p>';
                        }
                    } else {
                        echo '<p style="margin-left: 20px; color: #666; font-style: italic;">No treatments performed</p>';
                    }
                    ?>
                </div>
                
                <?php if (!empty($remarks)): ?>
                    <p style="margin-top: 20px; text-indent: 50px;">
                        <strong>Remarks:</strong> <?= htmlspecialchars($remarks) ?>
                    </p>
                <?php endif; ?>
                
                <p style="text-align: justify; line-height: 1.8; text-indent: 50px; margin-top: 25px;">
                    This certification is issued upon the request of the above-named person 
                    for whatever legal purpose it may serve.
                </p>
            </div>
            
            <div class="signature-area">
                <p>Examined by:</p>
                <div class="doctor-name">SILVERIO A. ACLADO, DMD</div>
                <p>University Dentist</p>
                <p class="license-number">Lic.# ______________</p>
            </div>
            
            <div class="footer">
                <p>OR# ______________</p>
                <p>ESSU-MEDS-INF-106 | Version 2</p>
                <p>Effectivity Date: March 15, 2024</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Auto-print if coming from form submission
        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('id') || urlParams.has('patient_name')) {
                // Optional: Uncomment the line below to auto-print when page loads
                // window.print();
            }
        };
    </script>
</body>
</html>