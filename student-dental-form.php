<?php
// Include database connection
include 'db.php';

// Initialize variables
$success_message = '';
$error_message = '';

// Get colleges for dropdown
$colleges = [];
$courses = [];

try {
    // FIXED: Using correct column names - college_id instead of id
    $college_sql = "SELECT college_id, name FROM college ORDER BY name";
    $college_stmt = $pdo->query($college_sql);
    $colleges = $college_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all courses initially - FIXED column names
    $course_sql = "SELECT c.course_id, c.name, c.college_id, col.name as college_name 
                   FROM course c 
                   JOIN college col ON c.college_id = col.college_id 
                   ORDER BY col.name, c.name";
    $course_stmt = $pdo->query($course_sql);
    $all_courses = $course_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Get college ID and course ID
        $college_id = $_POST['college_department'];
        $course_id = $_POST['course'];

        // Check if patient already exists
        $student_number = $_POST['student_number'];
        $check_sql = "SELECT patient_id FROM patient WHERE student_number = :student_number";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->bindParam(':student_number', $student_number);
        $check_stmt->execute();
        $existing_patient = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing_patient) {
            $patient_id = $existing_patient['patient_id'];
        } else {
            // Insert new patient
            $patient_sql = "INSERT INTO patient (
                student_number, college_id, course_id, year_level, section,
                surname, firstname, middlename, suffix, age, sex, civil_status,
                religion, address, date_of_birth, place_of_birth, contact_no,
                father_name, mother_maiden_name
            ) VALUES (
                :student_number, :college_id, :course_id, :year_level, :section,
                :surname, :firstname, :middlename, :suffix, :age, :sex, :civil_status,
                :religion, :address, :date_of_birth, :place_of_birth, :contact_no,
                :father_name, :mother_maiden_name
            )";
            
            $patient_stmt = $pdo->prepare($patient_sql);
            
            // Validate and handle empty dates
            $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
            
            $patient_stmt->bindParam(':student_number', $_POST['student_number']);
            $patient_stmt->bindParam(':college_id', $college_id);
            $patient_stmt->bindParam(':course_id', $course_id);
            $patient_stmt->bindParam(':year_level', $_POST['year']);
            $patient_stmt->bindParam(':section', $_POST['section']);
            $patient_stmt->bindParam(':surname', $_POST['surname']);
            $patient_stmt->bindParam(':first_name', $_POST['first_name']);
            $patient_stmt->bindParam(':middle_name', $_POST['middle_name']);
            $patient_stmt->bindParam(':suffix', $_POST['suffix']);
            $patient_stmt->bindParam(':age', $_POST['age']);
            $patient_stmt->bindParam(':sex', $_POST['sex']);
            $patient_stmt->bindParam(':civil_status', $_POST['civil_status']);
            $patient_stmt->bindParam(':religion', $_POST['religion']);
            $patient_stmt->bindParam(':address', $_POST['address']);
            $patient_stmt->bindParam(':date_of_birth', $date_of_birth);
            $patient_stmt->bindParam(':place_of_birth', $_POST['place_of_birth']);
            $patient_stmt->bindParam(':contact_no', $_POST['contact_no']);
            $patient_stmt->bindParam(':father_name', $_POST['father_name']);
            $patient_stmt->bindParam(':mother_maiden_name', $_POST['mother_maiden_name']);
            
            $patient_stmt->execute();
            $patient_id = $pdo->lastInsertId();

            // Insert emergency contact if provided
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
        }

        // Convert empty strings to NULL for integer fields
        function toIntOrNull($value) {
            return $value === '' ? null : (int)$value;
        }

        // Insert dental record - FIXED: Handle empty dates properly
        $dental_sql = "INSERT INTO dental_records (
            patient_id, oral_exam_date,
            dental_caries, gingivitis, debris, calculus, abnormal_growth,
            cleft_lip, others_condition, others_specify,
            permanent_teeth_present, permanent_sound_teeth, decayed_teeth,
            missing_teeth, filled_teeth, total_dmf_teeth,
            temporary_teeth_present, temporary_sound_teeth, decayed_temporary_teeth,
            filled_temporary_teeth, total_teeth,
            tooth_number, tooth_status, extraction, oral_prophy,
            permanent_filling, temporary_filling, sealant,
            others_treatment, others_treatment_specify,
            remarks, signature, record_date, attending_dentist, follow_up_date
        ) VALUES (
            :patient_id, :oral_exam_date,
            :dental_caries, :gingivitis, :debris, :calculus, :abnormal_growth,
            :cleft_lip, :others_condition, :others_specify,
            :permanent_teeth_present, :permanent_sound_teeth, :decayed_teeth,
            :missing_teeth, :filled_teeth, :total_dmf_teeth,
            :temporary_teeth_present, :temporary_sound_teeth, :decayed_temporary_teeth,
            :filled_temporary_teeth, :total_teeth,
            :tooth_number, :tooth_status, :extraction, :oral_prophy,
            :permanent_filling, :temporary_filling, :sealant,
            :others_treatment, :others_treatment_specify,
            :remarks, :signature, :record_date, :attending_dentist, :follow_up_date
        )";
        
        $dental_stmt = $pdo->prepare($dental_sql);
        
        // Bind dental parameters
        $dental_stmt->bindParam(':patient_id', $patient_id);
        
        // FIXED: Handle empty dates properly
        $oral_exam_date = !empty($_POST['oral_exam_date']) ? $_POST['oral_exam_date'] : date('Y-m-d');
        $record_date = date('Y-m-d'); // Use current date for record_date
        $follow_up_date = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
        
        $dental_stmt->bindParam(':oral_exam_date', $oral_exam_date);
        $dental_stmt->bindParam(':record_date', $record_date);
        
        // Oral Health Status - Part A
        $dental_stmt->bindValue(':dental_caries', isset($_POST['dental_caries']) ? 1 : 0);
        $dental_stmt->bindValue(':gingivitis', isset($_POST['gingivitis']) ? 1 : 0);
        $dental_stmt->bindValue(':debris', isset($_POST['debris']) ? 1 : 0);
        $dental_stmt->bindValue(':calculus', isset($_POST['calculus']) ? 1 : 0);
        $dental_stmt->bindValue(':abnormal_growth', isset($_POST['abnormal_growth']) ? 1 : 0);
        $dental_stmt->bindValue(':cleft_lip', isset($_POST['cleft_lip']) ? 1 : 0);
        $dental_stmt->bindValue(':others_condition', isset($_POST['others_condition']) ? 1 : 0);
        $others_specify = !empty($_POST['others_specify']) ? $_POST['others_specify'] : null;
        $dental_stmt->bindParam(':others_specify', $others_specify);
        
        // Oral Health Status - Part B - Convert empty values to NULL
        $permanent_teeth_present = toIntOrNull($_POST['permanent_teeth_present']);
        $permanent_sound_teeth = toIntOrNull($_POST['permanent_sound_teeth']);
        $decayed_teeth = toIntOrNull($_POST['decayed_teeth']);
        $missing_teeth = toIntOrNull($_POST['missing_teeth']);
        $filled_teeth = toIntOrNull($_POST['filled_teeth']);
        $total_dmf_teeth = toIntOrNull($_POST['total_dmf_teeth']);
        $temporary_teeth_present = toIntOrNull($_POST['temporary_teeth_present']);
        $temporary_sound_teeth = toIntOrNull($_POST['temporary_sound_teeth']);
        $decayed_temporary_teeth = toIntOrNull($_POST['decayed_temporary_teeth']);
        $filled_temporary_teeth = toIntOrNull($_POST['filled_temporary_teeth']);
        $total_teeth = toIntOrNull($_POST['total_teeth']);
        
        $dental_stmt->bindParam(':permanent_teeth_present', $permanent_teeth_present);
        $dental_stmt->bindParam(':permanent_sound_teeth', $permanent_sound_teeth);
        $dental_stmt->bindParam(':decayed_teeth', $decayed_teeth);
        $dental_stmt->bindParam(':missing_teeth', $missing_teeth);
        $dental_stmt->bindParam(':filled_teeth', $filled_teeth);
        $dental_stmt->bindParam(':total_dmf_teeth', $total_dmf_teeth);
        $dental_stmt->bindParam(':temporary_teeth_present', $temporary_teeth_present);
        $dental_stmt->bindParam(':temporary_sound_teeth', $temporary_sound_teeth);
        $dental_stmt->bindParam(':decayed_temporary_teeth', $decayed_temporary_teeth);
        $dental_stmt->bindParam(':filled_temporary_teeth', $filled_temporary_teeth);
        $dental_stmt->bindParam(':total_teeth', $total_teeth);
        
        // Treatment Information
        $tooth_number = !empty($_POST['tooth_number']) ? $_POST['tooth_number'] : null;
        $tooth_status = !empty($_POST['tooth_status']) ? $_POST['tooth_status'] : null;
        
        $dental_stmt->bindParam(':tooth_number', $tooth_number);
        $dental_stmt->bindParam(':tooth_status', $tooth_status);
        $dental_stmt->bindValue(':extraction', isset($_POST['extraction']) ? 1 : 0);
        $dental_stmt->bindValue(':oral_prophy', isset($_POST['oral_prophy']) ? 1 : 0);
        $dental_stmt->bindValue(':permanent_filling', isset($_POST['permanent_filling']) ? 1 : 0);
        $dental_stmt->bindValue(':temporary_filling', isset($_POST['temporary_filling']) ? 1 : 0);
        $dental_stmt->bindValue(':sealant', isset($_POST['sealant']) ? 1 : 0);
        $dental_stmt->bindValue(':others_treatment', isset($_POST['others_treatment']) ? 1 : 0);
        $others_treatment_specify = !empty($_POST['others_treatment_specify']) ? $_POST['others_treatment_specify'] : null;
        $dental_stmt->bindParam(':others_treatment_specify', $others_treatment_specify);
        
        // Additional Information
        $remarks = !empty($_POST['remarks']) ? $_POST['remarks'] : null;
        $signature = !empty($_POST['signature']) ? $_POST['signature'] : null;
        $attending_dentist = !empty($_POST['attending_dentist']) ? $_POST['attending_dentist'] : null;
        
        $dental_stmt->bindParam(':remarks', $remarks);
        $dental_stmt->bindParam(':signature', $signature);
        $dental_stmt->bindParam(':attending_dentist', $attending_dentist);
        $dental_stmt->bindParam(':follow_up_date', $follow_up_date);

        $dental_stmt->execute();

        // Commit transaction
        $pdo->commit();
        
        $success_message = "Dental record saved successfully!";
        
        // Redirect to patient list after successful submission
        echo "<script>
            setTimeout(function() {
                window.location.href = 'patientlist.php';
            }, 2000);
        </script>";
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error_message = "Error saving record: " . $e->getMessage();
        error_log("Dental form error: " . $e->getMessage());
    }
}
?>  

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STUDENT DENTAL FORM</title>
    <style>
        /* Your existing CSS styles remain the same */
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
        
        textarea {
            min-height: 60px;
            resize: vertical;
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
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-weight: bold;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Your existing dentition chart and other styles remain the same */
        .dentition-chart {
            margin: 20px 0;
            border: 2px solid #34495e;
            padding: 15px;
            background-color: #f8f9fa;
        }
        
        .chart-title {
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
            font-size: 16px;
            color: #2c3e50;
        }
        
        .teeth-grid {
            display: grid;
            grid-template-columns: repeat(10, 1fr);
            gap: 2px;
            margin-bottom: 15px;
        }
        
        .tooth {
            border: 1px solid #7f8c8d;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            cursor: pointer;
            position: relative;
            background-color: white;
        }
        
        .tooth:hover {
            background-color: #e8f4f8;
        }
        
        .tooth.selected {
            background-color: #d6eaf8;
            border: 2px solid #3498db;
        }

        .chart-title {
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
            font-size: 16px;
            color: #2c3e50;
        }
        
        .teeth-grid {
            display: grid;
            grid-template-columns: repeat(10, 1fr);
            gap: 2px;
            margin-bottom: 15px;
        }
        
        .tooth {
            border: 1px solid #7f8c8d;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            cursor: pointer;
            position: relative;
            background-color: white;
        }
        
        .tooth:hover {
            background-color: #e8f4f8;
        }
        
        .tooth.selected {
            background-color: #d6eaf8;
            border: 2px solid #3498db;
        }
        
        .tooth-label {
            position: absolute;
            font-size: 10px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .tooth-label.top {
            top: -18px;
        }
        
        .tooth-label.bottom {
            bottom: -18px;
        }
        
        .quadrant-label {
            text-align: center;
            font-weight: bold;
            margin: 10px 0;
            color: #2c3e50;
        }
        
        .legend {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-top: 20px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            font-size: 12px;
        }

        .color-box {
            width: 15px;
            height: 15px;
            margin-right: 8px;
            border: 1px solid #7f8c8d;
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
        
        .treatment-options {
            margin-top: 20px;
            padding: 15px;
            background-color: #ecf0f1;
            border-radius: 4px;
        }
        
        .treatment-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .treatment-row {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .treatment-row label {
            margin-bottom: 0;
            margin-right: 10px;
            min-width: 150px;
            font-weight: bold;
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
            <div class="main-title">UNIVERSITY INFIRMARY DENTAL FORM</div>
            <div class="sub-title">STUDENT PATIENTS INFO</div>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- Student Information Section -->
            <div class="student-info">
               <div class="student-info-item">
                    <label for="college_department">College/Department</label>
                    <select id="college_department" name="college_department" required onchange="loadCourses()">
                        <option value="">Select College</option>
                        <?php foreach ($colleges as $college): ?>
                            <!-- FIXED: Using college_id instead of id -->
                            <option value="<?php echo $college['college_id']; ?>"><?php echo htmlspecialchars($college['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="student-info-item">
                    <label for="course">Course</label>
                    <select id="course" name="course" required>
                        <option value="">Select Course</option>
                        <!-- Courses will be loaded dynamically via JavaScript -->
                    </select>
                </div>

                <div class="student-info-item">
                    <label for="year">Year</label>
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
                    <label for="section">Section</label>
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
                    <label for="student_number">Student No.</label>
                    <input type="text" id="student_number" name="student_number" required>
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
                            <option value="male">Male</option>
                            <option value="female">Female</option>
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
            
            <!-- Oral Health Status Section -->
            <div class="section">
                <div class="section-title">ORAL HEALTH STATUS</div>
                
                <div class="form-group">
                    <label for="oral_exam_date">Date of Oral Examination</label>
                    <input type="date" id="oral_exam_date" name="oral_exam_date">
                </div>
                
                <!-- Part A: Check if present -->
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
                
                <!-- Part B: Indicate Number -->
                <div style="font-weight: bold; margin-bottom: 10px;">B. Indicate Number</div>
                
                <!-- In the Part B: Indicate Number table section -->
                <table>
                    <tr>
                        <th>Parameter</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>No. of Permanent teeth present</td>
                        <td><input type="number" name="permanent_teeth_present" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Permanent sound teeth</td>
                        <td><input type="number" name="permanent_sound_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Decayed teeth (D)</td>
                        <td><input type="number" name="decayed_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Missing teeth (M)</td>
                        <td><input type="number" name="missing_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Filled teeth (F)</td>
                        <td><input type="number" name="filled_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>Total DMF Teeth</td>
                        <td><input type="number" name="total_dmf_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Temporary teeth present</td>
                        <td><input type="number" name="temporary_teeth_present" min="0" max="20" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Temporary sound teeth</td>
                        <td><input type="number" name="temporary_sound_teeth" min="0" max="20" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Decayed teeth (d)</td>
                        <td><input type="number" name="decayed_temporary_teeth" min="0" max="20" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of filled teeth (f)</td>
                        <td><input type="number" name="filled_temporary_teeth" min="0" max="20" value="0"></td>
                    </tr>
                    <tr>
                        <td>Total of teeth</td>
                        <td><input type="number" name="total_teeth" min="0" max="52" value="0"></td>
                    </tr>
                </table>
            </div>
            
            <!-- Dentition Status & Treatment Needs Section -->
            <div class="section">
                <div class="section-title">DENTITION STATUS & TREATMENT NEEDS</div>
                
                <div class="dentition-chart">
                    <!-- Your existing dentition chart HTML -->
                    <div class="chart-title">Legend</div>
                    
                    <!-- Upper Teeth - Permanent -->
                    <div class="quadrant-label">UPPER RIGHT PERMANENT</div>
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="18">18</div>
                        <div class="tooth" data-tooth="17">17</div>
                        <div class="tooth" data-tooth="16">16</div>
                        <div class="tooth" data-tooth="15">15</div>
                        <div class="tooth" data-tooth="14">14</div>
                        <div class="tooth" data-tooth="13">13</div>
                        <div class="tooth" data-tooth="12">12</div>
                        <div class="tooth" data-tooth="11">11</div>
                        <div class="tooth" data-tooth="21">21</div>
                        <div class="tooth" data-tooth="22">22</div>
                    </div>
                    
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="23">23</div>
                        <div class="tooth" data-tooth="24">24</div>
                        <div class="tooth" data-tooth="25">25</div>
                        <div class="tooth" data-tooth="26">26</div>
                        <div class="tooth" data-tooth="27">27</div>
                        <div class="tooth" data-tooth="28">28</div>
                        <div style="grid-column: span 4;"></div>
                    </div>
                    
                    <!-- Upper Teeth - Temporary -->
                    <div class="quadrant-label">UPPER RIGHT TEMPORARY</div>
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="55">55</div>
                        <div class="tooth" data-tooth="54">54</div>
                        <div class="tooth" data-tooth="53">53</div>
                        <div class="tooth" data-tooth="52">52</div>
                        <div class="tooth" data-tooth="51">51</div>
                        <div class="tooth" data-tooth="61">61</div>
                        <div class="tooth" data-tooth="62">62</div>
                        <div class="tooth" data-tooth="63">63</div>
                        <div class="tooth" data-tooth="64">64</div>
                        <div class="tooth" data-tooth="65">65</div>
                    </div>
                    
                    <!-- Lower Teeth - Temporary -->
                    <div class="quadrant-label">LOWER LEFT TEMPORARY</div>
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="85">85</div>
                        <div class="tooth" data-tooth="84">84</div>
                        <div class="tooth" data-tooth="83">83</div>
                        <div class="tooth" data-tooth="82">82</div>
                        <div class="tooth" data-tooth="81">81</div>
                        <div class="tooth" data-tooth="71">71</div>
                        <div class="tooth" data-tooth="72">72</div>
                        <div class="tooth" data-tooth="73">73</div>
                        <div class="tooth" data-tooth="74">74</div>
                        <div class="tooth" data-tooth="75">75</div>
                    </div>
                    
                    <!-- Lower Teeth - Permanent -->
                    <div class="quadrant-label">LOWER LEFT PERMANENT</div>
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="48">48</div>
                        <div class="tooth" data-tooth="47">47</div>
                        <div class="tooth" data-tooth="46">46</div>
                        <div class="tooth" data-tooth="45">45</div>
                        <div class="tooth" data-tooth="44">44</div>
                        <div class="tooth" data-tooth="43">43</div>
                        <div class="tooth" data-tooth="42">42</div>
                        <div class="tooth" data-tooth="41">41</div>
                        <div class="tooth" data-tooth="31">31</div>
                        <div class="tooth" data-tooth="32">32</div>
                    </div>
                    
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="33">33</div>
                        <div class="tooth" data-tooth="34">34</div>
                        <div class="tooth" data-tooth="35">35</div>
                        <div class="tooth" data-tooth="36">36</div>
                        <div class="tooth" data-tooth="37">37</div>
                        <div class="tooth" data-tooth="38">38</div>
                        <div style="grid-column: span 4;"></div>
                    </div>
                    
                    <!-- Legend -->
                    <div class="legend">
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ffffff;"></div>
                            <span>Sound</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ffcccc;"></div>
                            <span>Decayed</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ccccff;"></div>
                            <span>Filled</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #cccccc;"></div>
                            <span>Missing</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ffffcc;"></div>
                            <span>Unerupted</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ccffcc;"></div>
                            <span>Jacket Crown</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ffccff;"></div>
                            <span>Pontic</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ccffff;"></div>
                            <span>Sealant</span>
                        </div>
                    </div>
                </div>
                
                <!-- Treatment Options -->
                <div class="treatment-options">
                    <div class="treatment-grid">
                        <div>
                            <div class="treatment-row">
                                <label for="tooth_number">Tooth No.</label>
                                <input type="text" id="tooth_number" name="tooth_number" style="width: 80px;">
                            </div>
                            <div class="treatment-row">
                                <label for="tooth_status">Status</label>
                                <select id="tooth_status" name="tooth_status" style="width: 150px;">
                                    <option value="">Select</option>
                                    <option value="sound">Sound</option>
                                    <option value="decayed">Decayed</option>
                                    <option value="filled">Filled</option>
                                    <option value="missing">Missing</option>
                                    <option value="unerupted">Unerupted</option>
                                </select>
                            </div>
                            <div class="treatment-row">
                                <label for="extraction">Extraction</label>
                                <input type="checkbox" id="extraction" name="extraction">
                            </div>
                            <div class="treatment-row">
                                <label for="oral_prophy">Oral Prophy</label>
                                <input type="checkbox" id="oral_prophy" name="oral_prophy">
                            </div>
                        </div>
                        <div>
                            <div class="treatment-row">
                                <label for="permanent_filling">Permanent Filling</label>
                                <input type="checkbox" id="permanent_filling" name="permanent_filling">
                            </div>
                            <div class="treatment-row">
                                <label for="temporary_filling">Temporary Filling</label>
                                <input type="checkbox" id="temporary_filling" name="temporary_filling">
                            </div>
                            <div class="treatment-row">
                                <label for="sealant">Sealant</label>
                                <input type="checkbox" id="sealant" name="sealant">
                            </div>
                            <div class="treatment-row">
                                <label for="others_treatment">Others (specify)</label>
                                <input type="text" id="others_treatment" name="others_treatment">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Signature Area -->
                <div class="signature-area">
                    <div class="form-group">
                        <label for="remarks">Remarks</label>
                        <textarea id="remarks" name="remarks"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="attending_dentist">Attending Dentist</label>
                            <input type="text" id="attending_dentist" name="attending_dentist" required>
                        </div>
                        <div class="form-group">
                            <label for="signature">Signature</label>
                            <input type="text" id="signature" name="signature" required>
                        </div>
                        <div class="form-group">
                            <label for="follow_up_date">Follow-up Date</label>
                            <input type="date" id="follow_up_date" name="follow_up_date">
                        </div>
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
        // Course data from PHP - FIXED: Using course_id instead of id
        const allCourses = <?php echo json_encode($all_courses); ?>;

        function loadCourses() {
            const collegeSelect = document.getElementById('college_department');
            const courseSelect = document.getElementById('course');
            const selectedCollegeId = collegeSelect.value;

            // Clear current options
            courseSelect.innerHTML = '<option value="">Select Course</option>';

            if (selectedCollegeId) {
                // Filter courses by selected college
                const collegeCourses = allCourses.filter(course => course.college_id == selectedCollegeId);
                
                collegeCourses.forEach(course => {
                    const option = document.createElement('option');
                    // FIXED: Using course_id instead of id
                    option.value = course.course_id;
                    option.textContent = course.name;
                    courseSelect.appendChild(option);
                });
            }
        }

        // Add interactivity to the teeth chart
        document.addEventListener('DOMContentLoaded', function() {
            const teeth = document.querySelectorAll('.tooth');
            
            teeth.forEach(tooth => {
                tooth.addEventListener('click', function() {
                    // Update the tooth number field
                    document.getElementById('tooth_number').value = this.getAttribute('data-tooth');
                    
                    // Visual feedback
                    teeth.forEach(t => t.classList.remove('selected'));
                    this.classList.add('selected');
                });
            });
            
            // Update tooth appearance based on status
            const statusSelect = document.getElementById('tooth_status');
            statusSelect.addEventListener('change', function() {
                const selectedTooth = document.querySelector('.tooth.selected');
                const toothNumber = document.getElementById('tooth_number').value;
                
                if (selectedTooth && selectedTooth.getAttribute('data-tooth') === toothNumber) {
                    // Reset color
                    selectedTooth.style.backgroundColor = '';
                    
                    // Set color based on status
                    switch(this.value) {
                        case 'sound':
                            selectedTooth.style.backgroundColor = '#ffffff';
                            break;
                        case 'decayed':
                            selectedTooth.style.backgroundColor = '#ffcccc';
                            break;
                        case 'filled':
                            selectedTooth.style.backgroundColor = '#ccccff';
                            break;
                        case 'missing':
                            selectedTooth.style.backgroundColor = '#cccccc';
                            break;
                        case 'unerupted':
                            selectedTooth.style.backgroundColor = '#ffffcc';
                            break;
                    }
                }
            });
        });

        function goBack() {
            if(confirm('Are you sure you want to cancel? All unsaved changes will be lost.')) {
                window.location.href = 'dashcourse.php';
            }
        }

        // Auto-fill today's date for oral exam if empty
        document.addEventListener('DOMContentLoaded', function() {
            const oralExamDate = document.getElementById('oral_exam_date');
            if (oralExamDate && !oralExamDate.value) {
                const today = new Date().toISOString().split('T')[0];
                oralExamDate.value = today;
            }
        });
    </script>
</body>
</html>