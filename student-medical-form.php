<?php
// Include database connection
include 'db.php';

// Get colleges for dropdown
$colleges = [];
try {
    // FIXED: Using 'college' table instead of 'colleges'
    $college_sql = "SELECT college_id, name FROM college ORDER BY name";
    $college_stmt = $pdo->query($college_sql);
    $colleges = $college_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Step 1: Get college_id and course_id from form data
        $college_id = $_POST['college_department'];
        $course_id = $_POST['course'];
        
        error_log("Processing - College ID: " . $college_id . ", Course ID: " . $course_id);

        // Step 2: Insert into patient table - FIXED: Added patient_type = 'student'
        $patient_sql = "INSERT INTO patient (
            patient_type,
            student_number, college_id, course_id, year_level, section,
            surname, firstname, middlename, suffix, age, sex, civil_status, religion,
            address, date_of_birth, place_of_birth, contact_no, 
            father_name, mother_maiden_name
        ) VALUES (
            'student',
            :student_number, :college_id, :course_id, :year_level, :section,
            :surname, :firstname, :middlename, :suffix, :age, :sex, :civil_status, :religion,
            :address, :date_of_birth, :place_of_birth, :contact_no,
            :father_name, :mother_maiden_name
        )";
        
        $patient_stmt = $pdo->prepare($patient_sql);
        
        // Bind patient parameters - FIXED: Using correct column names
        $patient_stmt->bindParam(':student_number', $_POST['student_number']);
        $patient_stmt->bindParam(':college_id', $college_id);
        $patient_stmt->bindParam(':course_id', $course_id);
        $patient_stmt->bindParam(':year_level', $_POST['year']);
        $patient_stmt->bindParam(':section', $_POST['section']);
        $patient_stmt->bindParam(':surname', $_POST['surname']);
        $patient_stmt->bindParam(':firstname', $_POST['first_name']);
        $patient_stmt->bindParam(':middlename', $_POST['middle_name']);
        $patient_stmt->bindParam(':suffix', $_POST['suffix']);
        $patient_stmt->bindParam(':age', $_POST['age']);
        $patient_stmt->bindParam(':sex', $_POST['sex']);
        $patient_stmt->bindParam(':civil_status', $_POST['civil_status']);
        $patient_stmt->bindParam(':religion', $_POST['religion']);
        $patient_stmt->bindParam(':address', $_POST['address']);
        $patient_stmt->bindParam(':date_of_birth', $_POST['date_of_birth']);
        $patient_stmt->bindParam(':place_of_birth', $_POST['place_of_birth']);
        $patient_stmt->bindParam(':contact_no', $_POST['contact_no']);
        $patient_stmt->bindParam(':father_name', $_POST['father_name']);
        $patient_stmt->bindParam(':mother_maiden_name', $_POST['mother_maiden_name']);
        
        $patient_stmt->execute();
        $patient_id = $pdo->lastInsertId();
        
        error_log("Patient inserted with ID: " . $patient_id);
        
        // Step 3: Insert emergency contact
        if (!empty($_POST['emergency_name'])) {
            $emergency_sql = "INSERT INTO emergency_contacts (
                patient_id, full_name, relationship, contact_no, address
            ) VALUES (
                :patient_id, :full_name, :relationship, :contact_no, :address
            )";
            
            $emergency_stmt = $pdo->prepare($emergency_sql);
            $emergency_stmt->bindParam(':patient_id', $patient_id);
            $emergency_stmt->bindParam(':full_name', $_POST['emergency_name']);
            $emergency_stmt->bindParam(':relationship', $_POST['relationship']);
            $emergency_stmt->bindParam(':contact_no', $_POST['emergency_contact']);
            $emergency_stmt->bindParam(':address', $_POST['emergency_address']);
            $emergency_stmt->execute();
        }
        
        // Step 4: Insert medical records
        $medical_sql = "INSERT INTO medical_records (
            patient_id,
            past_hypertension, past_diabetes, past_cardiovascular, past_cancer,
            past_thyroid, past_asthma, past_operations, past_allergies, past_others,
            present_hypertension, present_diabetes, present_cardiovascular, present_cancer,
            present_thyroid, present_asthma, present_operations, present_allergies, present_others,
            family_hypertension, family_diabetes, family_cardiovascular, family_cancer,
            family_thyroid, family_asthma, family_allergies, family_others,
            current_medications,
            bp, hr, rr, temperature, height, weight, bmi,
            remarks, signature, date
        ) VALUES (
            :patient_id,
            :past_hypertension, :past_diabetes, :past_cardiovascular, :past_cancer,
            :past_thyroid, :past_asthma, :past_operations, :past_allergies, :past_others,
            :present_hypertension, :present_diabetes, :present_cardiovascular, :present_cancer,
            :present_thyroid, :present_asthma, :present_operations, :present_allergies, :present_others,
            :family_hypertension, :family_diabetes, :family_cardiovascular, :family_cancer,
            :family_thyroid, :family_asthma, :family_allergies, :family_others,
            :current_medications,
            :bp, :hr, :rr, :temperature, :height, :weight, :bmi,
            :remarks, :signature, :date
        )";
        
        $medical_stmt = $pdo->prepare($medical_sql);
        
        // Bind all medical history parameters
        $medical_stmt->bindParam(':patient_id', $patient_id);
        
        // Past Medical History
        $medical_stmt->bindValue(':past_hypertension', isset($_POST['past_hypertension']) ? 1 : 0);
        $medical_stmt->bindValue(':past_diabetes', isset($_POST['past_diabetes']) ? 1 : 0);
        $medical_stmt->bindValue(':past_cardiovascular', isset($_POST['past_cardiovascular']) ? 1 : 0);
        $medical_stmt->bindValue(':past_cancer', isset($_POST['past_cancer']) ? 1 : 0);
        $medical_stmt->bindValue(':past_thyroid', isset($_POST['past_thyroid']) ? 1 : 0);
        $medical_stmt->bindValue(':past_asthma', isset($_POST['past_asthma']) ? 1 : 0);
        $medical_stmt->bindValue(':past_operations', isset($_POST['past_operations']) ? 1 : 0);
        $medical_stmt->bindValue(':past_allergies', isset($_POST['past_allergies']) ? 1 : 0);
        $past_others = !empty($_POST['past_others']) ? $_POST['past_others'] : null;
        $medical_stmt->bindParam(':past_others', $past_others);
        
        // Present Medical History
        $medical_stmt->bindValue(':present_hypertension', isset($_POST['present_hypertension']) ? 1 : 0);
        $medical_stmt->bindValue(':present_diabetes', isset($_POST['present_diabetes']) ? 1 : 0);
        $medical_stmt->bindValue(':present_cardiovascular', isset($_POST['present_cardiovascular']) ? 1 : 0);
        $medical_stmt->bindValue(':present_cancer', isset($_POST['present_cancer']) ? 1 : 0);
        $medical_stmt->bindValue(':present_thyroid', isset($_POST['present_thyroid']) ? 1 : 0);
        $medical_stmt->bindValue(':present_asthma', isset($_POST['present_asthma']) ? 1 : 0);
        $medical_stmt->bindValue(':present_operations', isset($_POST['present_operations']) ? 1 : 0);
        $medical_stmt->bindValue(':present_allergies', isset($_POST['present_allergies']) ? 1 : 0);
        $present_others = !empty($_POST['present_others']) ? $_POST['present_others'] : null;
        $medical_stmt->bindParam(':present_others', $present_others);
        
        // Family Medical History
        $medical_stmt->bindValue(':family_hypertension', isset($_POST['family_hypertension']) ? 1 : 0);
        $medical_stmt->bindValue(':family_diabetes', isset($_POST['family_diabetes']) ? 1 : 0);
        $medical_stmt->bindValue(':family_cardiovascular', isset($_POST['family_cardiovascular']) ? 1 : 0);
        $medical_stmt->bindValue(':family_cancer', isset($_POST['family_cancer']) ? 1 : 0);
        $medical_stmt->bindValue(':family_thyroid', isset($_POST['family_thyroid']) ? 1 : 0);
        $medical_stmt->bindValue(':family_asthma', isset($_POST['family_asthma']) ? 1 : 0);
        $medical_stmt->bindValue(':family_allergies', isset($_POST['family_allergies']) ? 1 : 0);
        $family_others = !empty($_POST['family_others']) ? $_POST['family_others'] : null;
        $medical_stmt->bindParam(':family_others', $family_others);
        
        // Current medications and vital signs
        $current_medications = !empty($_POST['current_medications']) ? $_POST['current_medications'] : null;
        $medical_stmt->bindParam(':current_medications', $current_medications);
        
        $bp = !empty($_POST['bp']) ? $_POST['bp'] : null;
        $medical_stmt->bindParam(':bp', $bp);
        
        $hr = !empty($_POST['hr']) ? $_POST['hr'] : null;
        $medical_stmt->bindParam(':hr', $hr);
        
        $rr = !empty($_POST['rr']) ? $_POST['rr'] : null;
        $medical_stmt->bindParam(':rr', $rr);
        
        $temperature = !empty($_POST['temperature']) ? $_POST['temperature'] : null;
        $medical_stmt->bindParam(':temperature', $temperature);
        
        $height = !empty($_POST['height']) ? $_POST['height'] : null;
        $medical_stmt->bindParam(':height', $height);
        
        $weight = !empty($_POST['weight']) ? $_POST['weight'] : null;
        $medical_stmt->bindParam(':weight', $weight);
        
        $bmi = !empty($_POST['bmi']) ? $_POST['bmi'] : null;
        $medical_stmt->bindParam(':bmi', $bmi);
        
        $remarks = !empty($_POST['remarks']) ? $_POST['remarks'] : null;
        $medical_stmt->bindParam(':remarks', $remarks);
        
        $signature = !empty($_POST['signature']) ? $_POST['signature'] : null;
        $medical_stmt->bindParam(':signature', $signature);
        
        $date = !empty($_POST['date']) ? $_POST['date'] : date('Y-m-d');
        $medical_stmt->bindParam(':date', $date);
        
        $medical_stmt->execute();
        
        // Commit transaction
        $pdo->commit();
        
        echo "<script>
            alert('Medical record saved successfully!');
            window.location.href = 'dashcourse.php';
        </script>";
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error_message = addslashes($e->getMessage());
        echo "<script>
            alert('Error saving record: {$error_message}');
            console.error('Database Error: {$error_message}');
        </script>";
        error_log("Form submission error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STUDENT MEDICAL FORM</title>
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
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        th, td {
            border: 1px solid #bdc3c7;
            padding: 10px;
            text-align: left;
        }
        
        th {
            background-color: #ecf0f1;
            font-weight: bold;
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
        
        .student-info {
            display: flex;
            flex-wrap: nowrap;
            gap: 10px;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #ecf0f1;
            border-radius: 4px;
            align-items: flex-end;
        }
        
        .student-info-item {
            flex: 1;
            min-width: 0;
        }
        
        .student-info-item label {
            font-size: 12px;
            margin-bottom: 3px;
        }
        
        .student-info-item select,
        .student-info-item input {
            padding: 8px;
            font-size: 13px;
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
        
        .required::after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="header">
            <div class="main-title">UNIVERSITY INFIRMARY MEDICAL FORM</div>
            <div class="sub-title">STUDENT PATIENT'S INFO</div>
        </div>

        <form method="POST" action="">
            <!-- Student Information Section -->
            <div class="student-info">
                <div class="student-info-item">
                    <label for="college_department" class="required">College/Department</label>
                    <select id="college_department" name="college_department" required>
                        <option value="">Select College</option>
                        <?php foreach ($colleges as $college): ?>
                            <option value="<?php echo htmlspecialchars($college['college_id']); ?>">
                                <?php echo htmlspecialchars($college['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="student-info-item">
                    <label for="course" class="required">Course</label>
                    <select id="course" name="course" required>
                        <option value="">Select Course</option>
                    </select>
                </div>

                <div class="student-info-item">
                    <label for="year" class="required">Year</label>
                    <select id="year" name="year" required>
                        <option value="">Select</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>

                <div class="student-info-item">
                    <label for="section" class="required">Section</label>
                    <select id="section" name="section" required>
                        <option value="">Select</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                        <option value="E">E</option>
                        <option value="F">F</option>
                        <option value="None">None</option>
                    </select>
                </div>

                <div class="student-info-item">
                    <label for="student_number" class="required">Student No.</label>
                    <input type="text" id="student_number" name="student_number" required>
                </div>
            </div>

            <!-- Personal Information Section -->
            <div class="section">
                <div class="section-title">Personal Information</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="surname" class="required">Surname</label>
                        <input type="text" id="surname" name="surname" required>
                    </div>
                    <div class="form-group">
                        <label for="first_name" class="required">Firstname</label>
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
                        <label for="age" class="required">Age</label>
                        <input type="number" id="age" name="age" min="0" max="120" required>
                    </div>
                    <div class="form-group">
                        <label for="sex" class="required">Sex</label>
                        <select id="sex" name="sex" required>
                            <option value="">Select</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="civil_status" class="required">Civil Status</label>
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
                        <label for="date_of_birth" class="required">Date of Birth</label>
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
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="father_name">Father's Name</label>
                        <input type="text" id="father_name" name="father_name">
                    </div>
                    <div class="form-group">
                        <label for="mother_maiden_name">Mother's Maiden Name</label>
                        <input type="text" id="mother_maiden_name" name="mother_maiden_name">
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
                <button type="button" class="cancel-btn" onclick="goBack()">Cancel</button>
                <button type="submit" class="save-btn">Save</button>
            </div>
        </form>
        
        <div class="footer">
            ESSU-MEDS-INF-111 Version 2<br>
            Effectivity Date: March 15, 2026
        </div>
    </div>
    
    <script>
        // Load courses based on selected college
        document.getElementById('college_department').addEventListener('change', function() {
            const collegeId = this.value;
            const courseSelect = document.getElementById('course');
            
            courseSelect.innerHTML = '<option value="">Loading...</option>';
            
            if (collegeId) {
                fetch('get_courses.php?college_id=' + collegeId)
                    .then(response => response.json())
                    .then(courses => {
                        courseSelect.innerHTML = '<option value="">Select Course</option>';
                        courses.forEach(course => {
                            const option = document.createElement('option');
                            option.value = course.course_id;
                            option.textContent = course.name;
                            courseSelect.appendChild(option);
                        });
                    })
                    .catch(error => {
                        console.error('Error loading courses:', error);
                        courseSelect.innerHTML = '<option value="">Error loading courses</option>';
                    });
            } else {
                courseSelect.innerHTML = '<option value="">Select Course</option>';
            }
        });

        function goBack() {
            window.location.href = 'dashcourse.php';
        }

        // Auto-calculate BMI
        document.getElementById('height').addEventListener('input', calculateBMI);
        document.getElementById('weight').addEventListener('input', calculateBMI);

        function calculateBMI() {
            const height = parseFloat(document.getElementById('height').value) / 100;
            const weight = parseFloat(document.getElementById('weight').value);
            
            if (height && weight) {
                const bmi = (weight / (height * height)).toFixed(2);
                document.getElementById('bmi').value = bmi;
            }
        }
    </script>
</body>
</html>