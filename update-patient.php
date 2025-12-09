<?php
// Include database connection
include 'db.php';

// Get patient ID and visit type from URL parameters
$patient_id = isset($_GET['id']) ? $_GET['id'] : '';  // Keep as string since patient_id is VARCHAR
$visit_type = isset($_GET['visit_type']) ? $_GET['visit_type'] : 'medical';

// Fetch patient data
$patient = [];
$medical_history = [];

if (!empty($patient_id)) {
    try {
        // Get patient basic info - FIXED: Using correct column names
        $patient_sql = "SELECT p.*, c.name as college_name, cr.name as course_name 
                       FROM patient p 
                       LEFT JOIN college c ON p.college_id = c.college_id
                       LEFT JOIN course cr ON p.course_id = cr.course_id
                       WHERE p.patient_id = :patient_id";
        
        $patient_stmt = $pdo->prepare($patient_sql);
        $patient_stmt->bindParam(':patient_id', $patient_id, PDO::PARAM_STR);
        $patient_stmt->execute();
        $patient = $patient_stmt->fetch(PDO::FETCH_ASSOC);

        // Debug logging
        error_log("Searching for patient_id: " . $patient_id);
        error_log("Patient found: " . ($patient ? 'Yes' : 'No'));

        if ($patient) {
            // Get latest medical records - FIXED: Using id instead of patient_id
            $medical_sql = "SELECT * FROM medical_records 
                           WHERE patient_id = (SELECT id FROM patient WHERE patient_id = :patient_id)
                           ORDER BY created_at DESC LIMIT 1";
            
            $medical_stmt = $pdo->prepare($medical_sql);
            $medical_stmt->bindParam(':patient_id', $patient_id, PDO::PARAM_STR);
            $medical_stmt->execute();
            $medical_history = $medical_stmt->fetch(PDO::FETCH_ASSOC);
        }

    } catch (PDOException $e) {
        error_log("Database error in update-patient.php: " . $e->getMessage());
        die("Database error: " . $e->getMessage());
    }
}

if (!$patient) {
    // Debug information
    error_log("Patient ID searched: " . $patient_id);
    
    // Check if the patient exists without joins
    try {
        $check_sql = "SELECT * FROM patient WHERE patient_id = :patient_id";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->bindParam(':patient_id', $patient_id, PDO::PARAM_STR);
        $check_stmt->execute();
        $basic_patient = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($basic_patient) {
            error_log("Basic patient found but join failed");
            error_log("Patient data: " . print_r($basic_patient, true));
            error_log("Patient college_id: " . ($basic_patient['college_id'] ?? 'null'));
            error_log("Patient course_id: " . ($basic_patient['course_id'] ?? 'null'));
        } else {
            error_log("No patient found with patient_id: " . $patient_id);
        }
    } catch (PDOException $e) {
        error_log("Error in debug query: " . $e->getMessage());
    }
    
    die("Patient not found with ID: " . htmlspecialchars($patient_id) . ". Please check the patient ID and try again.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Patient Record | <?php echo htmlspecialchars($patient['firstname'] . ' ' . $patient['surname']); ?></title>
    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        
        body {
            margin: 0;
            padding: 20px;
            background-color: #054D00;
        }
        
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        
        .main-title {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #2c3e50;
        }
        
        .sub-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #34495e;
        }
        
        .section {
            margin-bottom: 25px;
            border: 1px solid #bdc3c7;
            padding: 20px;
            background-color: #fff;
        }
        
        .section-title {
            font-weight: bold;
            margin-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
            padding-bottom: 8px;
            color: #2c3e50;
            font-size: 16px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-size: 14px;
            font-weight: bold;
            color: #2c3c5e;
        }
        
        input[type="text"],
        input[type="date"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #bdc3c7;
            border-radius: 4px;
            font-size: 14px;
            background-color: #f8f9fa;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .patient-info {
            background-color: #ecf0f1;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .patient-info h3 {
            margin-top: 0;
            color: #2c3e50;
        }
        
        .visit-type-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            color: white;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .medical-badge {
            background-color: #3498db;
        }
        
        .dental-badge {
            background-color: #e74c3c;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin-right: 8px;
        }
        
        .checkbox-group label {
            margin-bottom: 0;
            font-weight: normal;
        }
        
        .button-group {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 25px;
        }
        
        .cancel-btn {
            background-color: #e74c3c;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        
        .save-btn {
            background-color: #2ecc71;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        
        .cancel-btn:hover {
            background-color: #c0392b;
        }
        
        .save-btn:hover {
            background-color: #27ae60;
        }
        
        .required::after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="header">
            <div class="main-title">UPDATE PATIENT RECORD</div>
            <div class="sub-title">VISIT TYPE: <?php echo strtoupper($visit_type); ?></div>
        </div>

        <div class="patient-info">
            <h3>Patient Information</h3>
            <p><strong>Patient ID:</strong> <?php echo htmlspecialchars($patient['patient_id']); ?></p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($patient['firstname'] . ' ' . ($patient['middlename'] ?? '') . ' ' . $patient['surname']); ?></p>
            <p><strong>Student No:</strong> <?php echo htmlspecialchars($patient['student_number'] ?? 'N/A'); ?></p>
            <p><strong>Course:</strong> <?php echo htmlspecialchars($patient['course_name'] ?? 'N/A'); ?></p>
            <p><strong>College:</strong> <?php echo htmlspecialchars($patient['college_name'] ?? 'N/A'); ?></p>
            <p><strong>Year & Section:</strong> <?php echo htmlspecialchars(($patient['year_level'] ?? '') . '-' . ($patient['section'] ?? '')); ?></p>
        </div>

        <div class="visit-type-badge <?php echo $visit_type . '-badge'; ?>">
            <?php echo strtoupper($visit_type) . ' VISIT'; ?>
        </div>

        <form method="POST" action="save-update.php">
            <input type="hidden" name="patient_id" value="<?php echo htmlspecialchars($patient['patient_id']); ?>">
            <input type="hidden" name="visit_type" value="<?php echo htmlspecialchars($visit_type); ?>">
            
            <?php if ($visit_type === 'medical'): ?>
                <!-- Medical Visit Form -->
                <div class="section">
                    <div class="section-title">MEDICAL FINDINGS AND DIAGNOSIS</div>
                    
                    <div class="form-group">
                        <label for="diagnosis_findings" class="required">Diagnosis/Findings</label>
                        <textarea id="diagnosis_findings" name="diagnosis_findings" required placeholder="Enter medical diagnosis and findings..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="treatment_plan" class="required">Treatment Plan</label>
                        <textarea id="treatment_plan" name="treatment_plan" required placeholder="Enter treatment plan and medications prescribed..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="remarks" class="required">Remarks</label>
                        <textarea id="remarks" name="remarks" required placeholder="Enter additional remarks or recommendations..."></textarea>
                    </div>
                </div>

                <!-- Vital Signs Section -->
                <div class="section">
                    <div class="section-title">VITAL SIGNS</div>
                    
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                        <div class="form-group">
                            <label for="bp">BP (Blood Pressure)</label>
                            <input type="text" id="bp" name="bp" placeholder="e.g., 120/80" value="<?php echo htmlspecialchars($medical_history['bp'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="hr">HR (Heart Rate)</label>
                            <input type="text" id="hr" name="hr" placeholder="bpm" value="<?php echo htmlspecialchars($medical_history['hr'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="rr">RR (Respiratory Rate)</label>
                            <input type="text" id="rr" name="rr" placeholder="breaths/min" value="<?php echo htmlspecialchars($medical_history['rr'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="temperature">T (Temperature)</label>
                            <input type="text" id="temperature" name="temperature" placeholder="°C" value="<?php echo htmlspecialchars($medical_history['temperature'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="height">HT (Height)</label>
                            <input type="text" id="height" name="height" placeholder="cm" value="<?php echo htmlspecialchars($medical_history['height'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="weight">WT (Weight)</label>
                            <input type="text" id="weight" name="weight" placeholder="kg" value="<?php echo htmlspecialchars($medical_history['weight'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- Dental Visit Form -->
                <div class="section">
                    <div class="section-title">DENTAL FINDINGS AND TREATMENT</div>
                    
                    <div class="form-group">
                        <label for="oral_exam_date">Date of Oral Examination</label>
                        <input type="date" id="oral_exam_date" name="oral_exam_date" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <!-- Oral Health Status - Part A -->
                    <div style="margin-bottom: 20px;">
                        <div style="font-weight: bold; margin-bottom: 10px;">A. Check ( ) if present (x) absent</div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="dental_caries" name="dental_caries">
                            <label for="dental_caries">Dental Caries</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="gingivitis" name="gingivitis">
                            <label for="gingivitis">Gingivitis/Periodontal Disease</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="debris" name="debris">
                            <label for="debris">Debris</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="calculus" name="calculus">
                            <label for="calculus">Calculus</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="abnormal_growth" name="abnormal_growth">
                            <label for="abnormal_growth">Abnormal Growth</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="cleft_lip" name="cleft_lip">
                            <label for="cleft_lip">Cleft Lip/Palate</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="others_condition" name="others_condition">
                            <label for="others_condition">Others (supernumerary/mesiodens, etc)</label>
                        </div>
                        
                        <div class="form-group">
                            <label for="others_specify">Specify Others:</label>
                            <input type="text" id="others_specify" name="others_specify">
                        </div>
                    </div>
                    
                    <!-- Oral Health Status - Part B -->
                    <div style="font-weight: bold; margin-bottom: 10px;">B. Indicate Number</div>
                    
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                        <div class="form-group">
                            <label for="permanent_teeth_present">No. of Permanent teeth present</label>
                            <input type="number" id="permanent_teeth_present" name="permanent_teeth_present" min="0" max="32" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="permanent_sound_teeth">No. of Permanent sound teeth</label>
                            <input type="number" id="permanent_sound_teeth" name="permanent_sound_teeth" min="0" max="32" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="decayed_teeth">No. of Decayed teeth (D)</label>
                            <input type="number" id="decayed_teeth" name="decayed_teeth" min="0" max="32" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="missing_teeth">No. of Missing teeth (M)</label>
                            <input type="number" id="missing_teeth" name="missing_teeth" min="0" max="32" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="filled_teeth">No. of Filled teeth (F)</label>
                            <input type="number" id="filled_teeth" name="filled_teeth" min="0" max="32" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="total_dmf_teeth">Total DMF Teeth</label>
                            <input type="number" id="total_dmf_teeth" name="total_dmf_teeth" min="0" max="32" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="temporary_teeth_present">No. of Temporary teeth present</label>
                            <input type="number" id="temporary_teeth_present" name="temporary_teeth_present" min="0" max="20" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="temporary_sound_teeth">No. of Temporary sound teeth</label>
                            <input type="number" id="temporary_sound_teeth" name="temporary_sound_teeth" min="0" max="20" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="decayed_temporary_teeth">No. of Decayed teeth (d)</label>
                            <input type="number" id="decayed_temporary_teeth" name="decayed_temporary_teeth" min="0" max="20" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="filled_temporary_teeth">No. of filled teeth (f)</label>
                            <input type="number" id="filled_temporary_teeth" name="filled_temporary_teeth" min="0" max="20" value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="total_teeth">Total of teeth</label>
                            <input type="number" id="total_teeth" name="total_teeth" min="0" max="52" value="0">
                        </div>
                    </div>
                    
                    <!-- Treatment Information -->
                    <div class="form-group">
                        <label for="tooth_number">Tooth Number</label>
                        <input type="text" id="tooth_number" name="tooth_number">
                    </div>
                    
                    <div class="form-group">
                        <label for="tooth_status">Tooth Status</label>
                        <select id="tooth_status" name="tooth_status">
                            <option value="">Select Status</option>
                            <option value="sound">Sound</option>
                            <option value="decayed">Decayed</option>
                            <option value="filled">Filled</option>
                            <option value="missing">Missing</option>
                            <option value="unerupted">Unerupted</option>
                        </select>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                        <div class="checkbox-group">
                            <input type="checkbox" id="extraction" name="extraction">
                            <label for="extraction">Extraction</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="oral_prophy" name="oral_prophy">
                            <label for="oral_prophy">Oral Prophy</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="permanent_filling" name="permanent_filling">
                            <label for="permanent_filling">Permanent Filling</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="temporary_filling" name="temporary_filling">
                            <label for="temporary_filling">Temporary Filling</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="sealant" name="sealant">
                            <label for="sealant">Sealant</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="others_treatment" name="others_treatment">
                            <label for="others_treatment">Others Treatment</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="others_treatment_specify">Specify Other Treatments:</label>
                        <input type="text" id="others_treatment_specify" name="others_treatment_specify">
                    </div>
                    
                    <div class="form-group">
                        <label for="dental_remarks" class="required">Remarks & Recommendations</label>
                        <textarea id="dental_remarks" name="dental_remarks" required placeholder="Enter dental remarks and recommendations..."></textarea>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Common Fields for Both Visit Types -->
            <div class="section">
                <div class="section-title">ADDITIONAL INFORMATION</div>
                
                <div class="form-group">
                    <label for="follow_up_date">Follow-up Date</label>
                    <input type="date" id="follow_up_date" name="follow_up_date">
                </div>
                
                <div class="form-group">
                    <label for="attending_physician" class="required">Attending Physician/Dentist</label>
                    <input type="text" id="attending_physician" name="attending_physician" required>
                </div>
                
                <div class="form-group">
                    <label for="signature" class="required">Signature</label>
                    <input type="text" id="signature" name="signature" required>
                </div>
            </div>
            
            <div class="button-group">
                <a href="patientlist.php?course=<?php echo urlencode($patient['course_name'] ?? ''); ?>&college=<?php echo urlencode($patient['college_name'] ?? ''); ?>" class="cancel-btn" style="text-decoration: none; display: inline-block;">
                    Cancel
                </a>
                <button type="submit" class="save-btn">Save Update</button>
            </div>
        </form>
    </div>

    <script>
        function goBack() {
            window.location.href = 'patientlist.php';
        }

        // Auto-fill today's date for follow-up if empty
        document.addEventListener('DOMContentLoaded', function() {
            const followUpDate = document.getElementById('follow_up_date');
            if (followUpDate && !followUpDate.value) {
                const today = new Date().toISOString().split('T')[0];
                followUpDate.value = today;
            }
        });
    </script>
</body>
</html>