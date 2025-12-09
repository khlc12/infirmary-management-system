<?php
session_start();
require 'db.php';

// Get employee ID and visit type from URL
$patient_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$visit_type = isset($_GET['visit_type']) ? $_GET['visit_type'] : '';

if ($patient_id <= 0 || !in_array($visit_type, ['medical', 'dental'])) {
    header('Location: employee-patientlist.php?type=faculty');
    exit();
}

try {
    // Fetch employee information from unified patient table
    $sql = "SELECT * FROM patient WHERE id = ? AND patient_type = 'employee'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$patient_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$employee) {
        echo "<script>alert('Employee not found!'); window.location.href='employee-patientlist.php?type=faculty';</script>";
        exit();
    }
    
} catch (PDOException $e) {
    error_log("Database error in update-employee: " . $e->getMessage());
    echo "<script>alert('Database error!'); window.location.href='employee-patientlist.php?type=faculty';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Employee Record - <?php echo ucfirst($visit_type); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #E8F5E9;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #054d00;
            padding-bottom: 15px;
        }
        
        .header h1 {
            color: #054d00;
            font-size: 28px;
        }
        
        .back-button {
            background-color: #054d00;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
        }
        
        .back-button:hover {
            background-color: #043800;
        }
        
        .patient-info {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        
        .patient-info h2 {
            color: #054d00;
            margin-bottom: 15px;
        }
        
        .patient-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .detail-item {
            display: flex;
            gap: 10px;
        }
        
        .detail-label {
            font-weight: bold;
            color: #054d00;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section h3 {
            color: #054d00;
            margin-bottom: 20px;
            border-bottom: 2px solid #054d00;
            padding-bottom: 10px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        label {
            font-weight: bold;
            margin-bottom: 5px;
            color: #054d00;
        }
        
        input[type="text"],
        input[type="date"],
        input[type="number"],
        select,
        textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 10px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .button-group {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
        }
        
        .submit-btn {
            background-color: #2ecc71;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        
        .submit-btn:hover {
            background-color: #27ae60;
        }
        
        .cancel-btn {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        
        .cancel-btn:hover {
            background-color: #c0392b;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Add New <?php echo ucfirst($visit_type); ?> Visit</h1>
            <a href="employee-patientlist.php?type=faculty" class="back-button">← Back to List</a>
        </div>
        
        <!-- Employee Information Display -->
        <div class="patient-info">
            <h2>Employee Information</h2>
            <div class="patient-details">
                <div class="detail-item">
                    <span class="detail-label">Patient ID:</span>
                    <span><?php echo htmlspecialchars($employee['patient_id'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Employee #:</span>
                    <span><?php echo htmlspecialchars($employee['employee_number']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Name:</span>
                    <span><?php echo htmlspecialchars($employee['firstname'] . ' ' . $employee['surname']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Department:</span>
                    <span><?php echo htmlspecialchars($employee['college_department']); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Visit Form -->
        <form method="POST" action="save-employee-update.php">
            <input type="hidden" name="patient_id" value="<?php echo $patient_id; ?>">
            <input type="hidden" name="visit_type" value="<?php echo $visit_type; ?>">
            
            <?php if ($visit_type === 'medical'): ?>
                <!-- Medical Visit Form -->
                <div class="form-section">
                    <h3>Vital Signs</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="bp">Blood Pressure:</label>
                            <input type="text" id="bp" name="bp" placeholder="e.g., 120/80">
                        </div>
                        <div class="form-group">
                            <label for="hr">Heart Rate:</label>
                            <input type="text" id="hr" name="hr" placeholder="bpm">
                        </div>
                        <div class="form-group">
                            <label for="rr">Respiratory Rate:</label>
                            <input type="text" id="rr" name="rr" placeholder="breaths/min">
                        </div>
                        <div class="form-group">
                            <label for="temperature">Temperature:</label>
                            <input type="text" id="temperature" name="temperature" placeholder="°C">
                        </div>
                        <div class="form-group">
                            <label for="height">Height (cm):</label>
                            <input type="number" id="height" name="height" step="0.1">
                        </div>
                        <div class="form-group">
                            <label for="weight">Weight (kg):</label>
                            <input type="number" id="weight" name="weight" step="0.1">
                        </div>
                        <div class="form-group">
                            <label for="bmi">BMI:</label>
                            <input type="text" id="bmi" name="bmi" readonly>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Medical Information</h3>
                    <div class="form-group full-width">
                        <label for="current_medications">Current Medications / Treatment Plan:</label>
                        <textarea id="current_medications" name="current_medications"></textarea>
                    </div>
                    <div class="form-group full-width">
                        <label for="remarks">Remarks / Diagnosis:</label>
                        <textarea id="remarks" name="remarks"></textarea>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Dental Visit Form -->
                <div class="form-section">
                    <h3>Oral Health Status</h3>
                    <div class="form-group">
                        <label for="oral_exam_date">Oral Examination Date:</label>
                        <input type="date" id="oral_exam_date" name="oral_exam_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Conditions Present:</label>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" id="dental_caries" name="dental_caries" value="1">
                                <label for="dental_caries">Dental Caries</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="gingivitis" name="gingivitis" value="1">
                                <label for="gingivitis">Gingivitis</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="debris" name="debris" value="1">
                                <label for="debris">Debris</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="calculus" name="calculus" value="1">
                                <label for="calculus">Calculus</label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Tooth Count</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="permanent_teeth_present">Permanent Teeth Present:</label>
                            <input type="number" id="permanent_teeth_present" name="permanent_teeth_present" min="0" max="32" value="0">
                        </div>
                        <div class="form-group">
                            <label for="decayed_teeth">Decayed (D):</label>
                            <input type="number" id="decayed_teeth" name="decayed_teeth" min="0" max="32" value="0">
                        </div>
                        <div class="form-group">
                            <label for="missing_teeth">Missing (M):</label>
                            <input type="number" id="missing_teeth" name="missing_teeth" min="0" max="32" value="0">
                        </div>
                        <div class="form-group">
                            <label for="filled_teeth">Filled (F):</label>
                            <input type="number" id="filled_teeth" name="filled_teeth" min="0" max="32" value="0">
                        </div>
                        <div class="form-group">
                            <label for="total_dmf_teeth">Total DMF:</label>
                            <input type="number" id="total_dmf_teeth" name="total_dmf_teeth" min="0" max="32" value="0" readonly>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Treatment Information</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="tooth_number">Tooth Number:</label>
                            <input type="text" id="tooth_number" name="tooth_number">
                        </div>
                        <div class="form-group">
                            <label for="status">Status:</label>
                            <select id="status" name="status">
                                <option value="">Select</option>
                                <option value="sound">Sound</option>
                                <option value="decayed">Decayed</option>
                                <option value="filled">Filled</option>
                                <option value="missing">Missing</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Treatment Performed:</label>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" id="extraction" name="extraction" value="1">
                                <label for="extraction">Extraction</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="oral_prophy" name="oral_prophy" value="1">
                                <label for="oral_prophy">Oral Prophylaxis</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="permanent_filling" name="permanent_filling" value="1">
                                <label for="permanent_filling">Permanent Filling</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="sealant" name="sealant" value="1">
                                <label for="sealant">Sealant</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="dental_remarks">Remarks:</label>
                        <textarea id="dental_remarks" name="dental_remarks"></textarea>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Common Fields -->
            <div class="form-section">
                <h3>Additional Information</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="signature">Attending Healthcare Provider:</label>
                        <input type="text" id="signature" name="signature" required>
                    </div>
                    <div class="form-group">
                        <label for="visit_date">Visit Date:</label>
                        <input type="date" id="visit_date" name="visit_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="button-group">
                <button type="button" class="cancel-btn" onclick="window.location.href='employee-patientlist.php?type=faculty'">Cancel</button>
                <button type="submit" class="submit-btn">Save Visit Record</button>
            </div>
        </form>
    </div>
    
    <script>
        // Calculate BMI automatically for medical visits
        <?php if ($visit_type === 'medical'): ?>
        document.getElementById('height').addEventListener('input', calculateBMI);
        document.getElementById('weight').addEventListener('input', calculateBMI);
        
        function calculateBMI() {
            const height = parseFloat(document.getElementById('height').value) / 100;
            const weight = parseFloat(document.getElementById('weight').value);
            
            if (height > 0 && weight > 0) {
                const bmi = (weight / (height * height)).toFixed(1);
                document.getElementById('bmi').value = bmi;
            }
        }
        <?php endif; ?>
        
        // Calculate Total DMF for dental visits
        <?php if ($visit_type === 'dental'): ?>
        document.getElementById('decayed_teeth').addEventListener('input', calculateDMF);
        document.getElementById('missing_teeth').addEventListener('input', calculateDMF);
        document.getElementById('filled_teeth').addEventListener('input', calculateDMF);
        
        function calculateDMF() {
            const decayed = parseInt(document.getElementById('decayed_teeth').value) || 0;
            const missing = parseInt(document.getElementById('missing_teeth').value) || 0;
            const filled = parseInt(document.getElementById('filled_teeth').value) || 0;
            const total = decayed + missing + filled;
            document.getElementById('total_dmf_teeth').value = total;
        }
        
        // Set default oral exam date
        document.getElementById('oral_exam_date').value = '<?php echo date('Y-m-d'); ?>';
        <?php endif; ?>
    </script>
</body>
</html>