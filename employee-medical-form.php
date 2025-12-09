<?php
// Get employee type from URL
$employee_type = isset($_GET['type']) ? $_GET['type'] : 'Faculty';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMPLOYEE MEDICAL FORM</title>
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
            max-width: 1000px;
            margin: 0 auto;
            background-color: #ffffffff;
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
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 12px;
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 12px;
            flex: 1;
            min-width: 200px;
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
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #bdc3c7;
            border-radius: 4px;
            font-size: 14px;
            background-color: #f8f9fa;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }
        
        .checkbox-group label {
            margin-bottom: 0;
            margin-left: 8px;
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
        
        .footer {
            text-align: right;
            font-size: 12px;
            margin-top: 20px;
            color: #7f8c8d;
            border-top: 1px solid #ecf0f1;
            padding-top: 10px;
        }
        
        .employee-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #ecf0f1;
            border-radius: 4px;
            gap: 15px;
        }
        
        .employee-info-item {
            flex: 1;
        }
        
        .emergency-section {
            background-color: #fff9e6;
            border-left: 4px solid #f39c12;
        }
        
        .medical-history-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .medical-history-section {
            border: 1px solid #bdc3c7;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        
        .medical-history-title {
            font-weight: bold;
            margin-bottom: 10px;
            text-align: center;
            color: #2c3e50;
        }
        
        .vital-signs-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .vital-sign {
            display: flex;
            flex-direction: column;
        }
        
        .vital-sign label {
            font-size: 12px;
            margin-bottom: 5px;
        }
        
        .signature-area {
            margin-top: 20px;
            border-top: 1px solid #bdc3c7;
            padding-top: 15px;
        }
        
        .signature-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .signature-field {
            flex: 1;
            margin-right: 15px;
        }
        
        .signature-field:last-child {
            margin-right: 0;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="header">
            <div class="main-title">UNIVERSITY INFIRMARY MEDICAL FORM</div>
            <div class="sub-title">EMPLOYEE PATIENT'S INFO</div>
        </div>

        <form method="POST" action="save-faculty-medical.php" id="medicalForm">
            <!-- Employee Information Section -->
            <div class="employee-info">
                <div class="employee-info-item">
                    <label for="college_department">College/Department</label>
                    <select id="college_department" name="college_department" required>
                        <option value="">Select</option>
                        <option value="CCS">College of Computer Studies</option>
                        <option value="CCJE">College of Criminal Justice</option>
                        <option value="COE">College of Engineering</option>
                        <option value="COED">College of Education</option>
                        <option value="CAS">College of Arts and Science</option>
                        <option value="CS">College of Science</option>
                        <option value="CFAS">College of Fisheries and Aquatic Science</option>
                        <option value="CBMA">College of Business Management Accountancy</option>
                        <option value="CAG">College of Agriculture</option>
                        <option value="COT">College of Technology</option>
                        <option value="CONAS">College of Nursing and Allied Science</option>
                        <option value="COHM">College of Hospitality Management</option>
                        <option value="GS">Graduate School</option>
                    </select>
                </div>
                
                <div class="employee-info-item">
                    <label for="employee_number">Employee No.</label>
                    <input type="text" id="employee_number" name="employee_number" required>
                </div>
            </div>

            <!-- Personal Information Section -->
            <div class="section">
                <div class="section-title">Personal Information</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="surname">Surname</label>
                        <input type="text" id="surname" name="surname" required>
                    </div>
                    <div class="form-group">
                        <label for="first_name">Firstname</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="middle_name">Middlename</label>
                        <input type="text" id="middle_name" name="middle_name">
                    </div>
                    <div class="form-group">
                        <label for="suffix">Suffix</label>
                        <select id="suffix" name="suffix">
                            <option value="">Select</option>
                            <option value="">None</option>
                            <option value="Jr.">Jr.</option>
                            <option value="Sr.">Sr.</option>
                            <option value="II">II</option>
                            <option value="III">III</option>
                            <option value="IV">IV</option>
                            <option value="V">V</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="age">Age</label>
                        <input type="number" id="age" name="age" min="0" max="120" required>
                    </div>
                    <div class="form-group">
                        <label for="sex">Sex</label>
                        <select id="sex" name="sex" required>
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="civil_status">Civil Status</label>
                        <select id="civil_status" name="civil_status" required>
                            <option value="">Select</option>
                            <option value="single">Single</option>
                            <option value="married">Married</option>
                            <option value="divorced">Divorced</option>
                            <option value="widowed">Widowed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="religion">Religion</label>
                        <select id="religion" name="religion">
                            <option value="">Select</option>
                            <option value="Roman Catholic">Roman Catholic</option>
                            <option value="Islam">Islam</option>
                            <option value="Iglesia ni Cristo">Iglesia ni Cristo</option>
                            <option value="Evangelical">Evangelical</option>
                            <option value="Baptist">Baptist</option>
                            <option value="Methodist">Methodist</option>
                            <option value="Seventh-day Adventist">Seventh-day Adventist</option>
                            <option value="Church of Christ">Church of Christ</option>
                            <option value="Jehovah's Witness">Jehovah's Witness</option>
                            <option value="Mormon">Mormon</option>
                            <option value="Buddhist">Buddhist</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Agnostic">Agnostic</option>
                            <option value="Atheist">Atheist</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <input type="text" id="address" name="address" placeholder="Street House No. Brgy, Municipality, Province">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" required>
                    </div>
                    <div class="form-group">
                        <label for="place_of_birth">Place of Birth</label>
                        <input type="text" id="place_of_birth" name="place_of_birth" placeholder="City/Municipality, Province">
                    </div>
                    <div class="form-group">
                        <label for="contact_no">Contact No</label>
                        <input type="text" id="contact_no" name="contact_no">
                    </div>
                </div>
            </div>
            
            <!-- Emergency Contact Section -->
            <div class="section emergency-section">
                <div class="section-title">In Case of Emergency, Person to notify:</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="emergency_name">Complete Name</label>
                        <input type="text" id="emergency_name" name="emergency_name">
                    </div>
                    <div class="form-group">
                        <label for="relationship">Relationship</label>
                        <select id="relationship" name="relationship">
                            <option value="">Select</option>
                            <option value="Parent">Parent</option>
                            <option value="Spouse">Spouse</option>
                            <option value="Sibling">Sibling</option>
                            <option value="Child">Child</option>
                            <option value="Grandparent">Grandparent</option>
                            <option value="Uncle/Aunt">Uncle/Aunt</option>
                            <option value="Cousin">Cousin</option>
                            <option value="Friend">Friend</option>
                            <option value="Guardian">Guardian</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact">Contact</label>
                        <input type="text" id="emergency_contact" name="emergency_contact">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="emergency_address">Address</label>
                    <input type="text" id="emergency_address" name="emergency_address" placeholder="Street House No. Brgy, Municipality, Province">
                </div>
            </div>
            
            <!-- Medical History Section -->
            <div class="section">
                <div class="section-title">MEDICAL HISTORY</div>
                
                <div class="medical-history-grid">
                    <!-- Past Medical History -->
                    <div class="medical-history-section">
                        <div class="medical-history-title">Past Medical History</div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="past_hypertension" name="past_hypertension">
                            <label for="past_hypertension">Hypertension</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="past_diabetes" name="past_diabetes">
                            <label for="past_diabetes">Diabetes</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="past_cardiovascular" name="past_cardiovascular">
                            <label for="past_cardiovascular">Cardiovascular Disease</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="past_cancer" name="past_cancer">
                            <label for="past_cancer">Cancer</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="past_thyroid" name="past_thyroid">
                            <label for="past_thyroid">Thyroid Disease</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="past_asthma" name="past_asthma">
                            <label for="past_asthma">Asthma</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="past_operations" name="past_operations">
                            <label for="past_operations">Operations</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="past_allergies" name="past_allergies">
                            <label for="past_allergies">Allergies</label>
                        </div>
                        <div class="form-group" style="margin-top: 10px;">
                            <label for="past_others">Others:</label>
                            <input type="text" id="past_others" name="past_others">
                        </div>
                    </div>
                    
                    <!-- Present Medical History -->
                    <div class="medical-history-section">
                        <div class="medical-history-title">Present Medical History</div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="present_hypertension" name="present_hypertension">
                            <label for="present_hypertension">Hypertension</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="present_diabetes" name="present_diabetes">
                            <label for="present_diabetes">Diabetes</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="present_cardiovascular" name="present_cardiovascular">
                            <label for="present_cardiovascular">Cardiovascular Disease</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="present_cancer" name="present_cancer">
                            <label for="present_cancer">Cancer</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="present_thyroid" name="present_thyroid">
                            <label for="present_thyroid">Thyroid Disease</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="present_asthma" name="present_asthma">
                            <label for="present_asthma">Asthma</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="present_operations" name="present_operations">
                            <label for="present_operations">Operations</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="present_allergies" name="present_allergies">
                            <label for="present_allergies">Allergies</label>
                        </div>
                        <div class="form-group" style="margin-top: 10px;">
                            <label for="present_others">Others:</label>
                            <input type="text" id="present_others" name="present_others">
                        </div>
                    </div>
                    
                    <!-- Family Medical History -->
                    <div class="medical-history-section">
                        <div class="medical-history-title">Family Medical History</div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="family_hypertension" name="family_hypertension">
                            <label for="family_hypertension">Hypertension</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="family_diabetes" name="family_diabetes">
                            <label for="family_diabetes">Diabetes</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="family_cardiovascular" name="family_cardiovascular">
                            <label for="family_cardiovascular">Cardiovascular Disease</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="family_cancer" name="family_cancer">
                            <label for="family_cancer">Cancer</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="family_thyroid" name="family_thyroid">
                            <label for="family_thyroid">Thyroid Disease</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="family_asthma" name="family_asthma">
                            <label for="family_asthma">Asthma</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" id="family_allergies" name="family_allergies">
                            <label for="family_allergies">Allergies</label>
                        </div>
                        <div class="form-group" style="margin-top: 10px;">
                            <label for="family_others">Others:</label>
                            <input type="text" id="family_others" name="family_others">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Current Medications Section -->
            <div class="section">
                <div class="section-title">CURRENT MEDICATIONS</div>
                <div class="form-group">
                    <textarea id="current_medications" name="current_medications" rows="4" placeholder="List current medications here..."></textarea>
                </div>
            </div>
            
            <!-- Vital Signs Section -->
            <div class="section">
                <div class="section-title">VITAL SIGNS</div>
                <div class="vital-signs-grid">
                    <div class="vital-sign">
                        <label for="bp">BP (Blood Pressure)</label>
                        <input type="text" id="bp" name="bp" placeholder="e.g., 120/80">
                    </div>
                    <div class="vital-sign">
                        <label for="hr">HR (Heart Rate)</label>
                        <input type="text" id="hr" name="hr" placeholder="bpm">
                    </div>
                    <div class="vital-sign">
                        <label for="rr">RR (Respiratory Rate)</label>
                        <input type="text" id="rr" name="rr" placeholder="breaths/min">
                    </div>
                    <div class="vital-sign">
                        <label for="temperature">T (Temperature)</label>
                        <input type="text" id="temperature" name="temperature" placeholder="°C">
                    </div>
                    <div class="vital-sign">
                        <label for="height">HT (Height)</label>
                        <input type="text" id="height" name="height" placeholder="cm">
                    </div>
                    <div class="vital-sign">
                        <label for="weight">WT (Weight)</label>
                        <input type="text" id="weight" name="weight" placeholder="kg">
                    </div>
                    <div class="vital-sign">
                        <label for="bmi">BMI</label>
                        <input type="text" id="bmi" name="bmi" readonly>
                    </div>
                </div>
            </div>
            
            <!-- Signature Area -->
            <div class="signature-area">
                <div class="signature-row">
                    <div class="signature-field">
                        <label for="remarks">Remarks</label>
                        <input type="text" id="remarks" name="remarks">
                    </div>
                    <div class="signature-field">
                        <label for="signature">Signature</label>
                        <input type="text" id="signature" name="signature">
                    </div>
                    <div class="signature-field">
                        <label for="date">Date</label>
                        <input type="date" id="date" name="date">
                    </div>
                </div>
            </div>
            
            <div class="button-group">
                <button type="button" onclick="window.location.href='dashfaculty.php'" class="cancel-btn">Cancel</button>
                <button type="submit" class="save-btn">Save Medical Record</button>
            </div>
        </form>
        
        <div class="footer">
            ESSU-MEDS-INF-111 Version 2<br>
            Effectivity Date: March 15, 2026
        </div>
    </div>
    
    <script>
        // Calculate BMI automatically when height and weight are entered
        document.addEventListener('DOMContentLoaded', function() {
            const heightInput = document.getElementById('height');
            const weightInput = document.getElementById('weight');
            const bmiInput = document.getElementById('bmi');
            
            function calculateBMI() {
                const height = parseFloat(heightInput.value) / 100; // Convert cm to meters
                const weight = parseFloat(weightInput.value);
                
                if (height > 0 && weight > 0) {
                    const bmi = (weight / (height * height)).toFixed(1);
                    bmiInput.value = bmi;
                }
            }
            
            heightInput.addEventListener('input', calculateBMI);
            weightInput.addEventListener('input', calculateBMI);
            
            // Set today's date
            document.getElementById('date').value = new Date().toISOString().split('T')[0];
        });
    </script>
</body>
</html>