<?php
session_start();
require 'auth_helper.php';
require 'db.php';

// Require login
requireLogin();

// Check appropriate permission
requirePermission('create_medical_records'); // or 'create_dental_records'

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        echo "<pre>Debug: Starting dental form processing...</pre>";
        
        // Debug: Show received data
        echo "<pre>Received POST data:\n";
        print_r($_POST);
        echo "</pre>";
        
        $pdo->beginTransaction();
        echo "<pre>Debug: Transaction started</pre>";
        
        // Step 1: Check if patient already exists by employee number
        $employee_number = $_POST['employee_number'];
        echo "<pre>Debug: Checking for employee number: $employee_number</pre>";
        
        $checkSql = "SELECT id FROM patient WHERE employee_number = ? AND patient_type = 'employee'";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$employee_number]);
        $existingPatient = $stmt->fetch();
        
        if ($existingPatient) {
            echo "<pre>Debug: Found existing patient with ID: " . $existingPatient['id'] . "</pre>";
            $patient_id = $existingPatient['id'];
            
            // Update existing patient
            $updateSql = "UPDATE patient SET 
                college_department = ?, surname = ?, firstname = ?, middlename = ?,
                suffix = ?, age = ?, sex = ?, civil_status = ?, religion = ?,
                address = ?, date_of_birth = ?, place_of_birth = ?, contact_no = ?,
                updated_at = CURRENT_TIMESTAMP
                WHERE id = ?";
            
            $stmt = $pdo->prepare($updateSql);
            $result = $stmt->execute([
                $_POST['college_department'],
                $_POST['surname'],
                $_POST['first_name'],
                $_POST['middle_name'],
                $_POST['suffix'] ?? null,
                $_POST['age'],
                $_POST['sex'],
                $_POST['civil_status'],
                $_POST['religion'] ?? null,
                $_POST['address'] ?? null,
                $_POST['date_of_birth'],
                $_POST['place_of_birth'] ?? null,
                $_POST['contact_no'] ?? null,
                $patient_id
            ]);
            
            echo "<pre>Debug: Patient updated: " . ($result ? 'Success' : 'Failed') . "</pre>";
            
        } else {
            echo "<pre>Debug: Creating new patient...</pre>";
            
            // Insert new patient
            $patientSql = "INSERT INTO patient (
                patient_type, employee_number, college_department, 
                surname, firstname, middlename, suffix, age, sex, 
                civil_status, religion, address, date_of_birth, 
                place_of_birth, contact_no
            ) VALUES ('employee', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($patientSql);
            $result = $stmt->execute([
                $_POST['employee_number'],
                $_POST['college_department'],
                $_POST['surname'],
                $_POST['first_name'],
                $_POST['middle_name'],
                $_POST['suffix'] ?? null,
                $_POST['age'],
                $_POST['sex'],
                $_POST['civil_status'],
                $_POST['religion'] ?? null,
                $_POST['address'] ?? null,
                $_POST['date_of_birth'],
                $_POST['place_of_birth'] ?? null,
                $_POST['contact_no'] ?? null
            ]);
            
            $patient_id = $pdo->lastInsertId();
            echo "<pre>Debug: New patient created with ID: $patient_id</pre>";
            echo "<pre>Debug: Insert result: " . ($result ? 'Success' : 'Failed') . "</pre>";
        }
        
        // Step 2: Handle emergency contact
        if (!empty($_POST['emergency_name'])) {
            echo "<pre>Debug: Processing emergency contact...</pre>";
            
            $checkEmergencySql = "SELECT id FROM emergency_contacts WHERE patient_id = ?";
            $stmt = $pdo->prepare($checkEmergencySql);
            $stmt->execute([$patient_id]);
            $existingEmergency = $stmt->fetch();
            
            if ($existingEmergency) {
                echo "<pre>Debug: Updating existing emergency contact</pre>";
                $updateEmergencySql = "UPDATE emergency_contacts SET 
                    full_name = ?, relationship = ?, contact_no = ?, address = ?
                    WHERE patient_id = ?";
                $stmt = $pdo->prepare($updateEmergencySql);
                $stmt->execute([
                    $_POST['emergency_name'],
                    $_POST['relationship'] ?? null,
                    $_POST['emergency_contact'] ?? null,
                    $_POST['emergency_address'] ?? null,
                    $patient_id
                ]);
            } else {
                echo "<pre>Debug: Creating new emergency contact</pre>";
                $emergencySql = "INSERT INTO emergency_contacts (
                    patient_id, full_name, relationship, contact_no, address
                ) VALUES (?, ?, ?, ?, ?)";
                
                $stmt = $pdo->prepare($emergencySql);
                $stmt->execute([
                    $patient_id,
                    $_POST['emergency_name'],
                    $_POST['relationship'] ?? null,
                    $_POST['emergency_contact'] ?? null,
                    $_POST['emergency_address'] ?? null
                ]);
            }
            echo "<pre>Debug: Emergency contact processed</pre>";
        }
        
        // Step 3: Insert dental record
        echo "<pre>Debug: Creating dental record...</pre>";
        
        // Prepare date values
        $oralExamDate = !empty($_POST['oral_exam_date']) ? $_POST['oral_exam_date'] : date('Y-m-d');
        $recordDate = !empty($_POST['date']) ? $_POST['date'] : date('Y-m-d');
        $followUpDate = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
        
        $dentalSql = "INSERT INTO dental_records (
            patient_id, oral_exam_date, 
            dental_caries, gingivitis, debris, calculus,
            abnormal_growth, cleft_lip, others_condition, others_specify,
            permanent_teeth_present, permanent_sound_teeth, decayed_teeth, missing_teeth,
            filled_teeth, total_dmf_teeth, temporary_teeth_present, temporary_sound_teeth,
            decayed_temporary_teeth, filled_temporary_teeth, total_teeth,
            tooth_number, tooth_status, 
            extraction, oral_prophy, permanent_filling,
            temporary_filling, sealant, others_treatment, others_treatment_specify,
            remarks, signature, date, attending_dentist, follow_up_date
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($dentalSql);
        $result = $stmt->execute([
            $patient_id,                                          // 1
            $oralExamDate,                                        // 2
            // Oral Examination Findings (8 checkboxes + 1 text = 9)
            isset($_POST['dental_caries']) ? 1 : 0,              // 3
            isset($_POST['gingivitis']) ? 1 : 0,                 // 4
            isset($_POST['debris']) ? 1 : 0,                     // 5
            isset($_POST['calculus']) ? 1 : 0,                   // 6
            isset($_POST['abnormal_growth']) ? 1 : 0,            // 7
            isset($_POST['cleft_lip']) ? 1 : 0,                  // 8
            isset($_POST['others_condition']) ? 1 : 0,           // 9
            $_POST['others_specify'] ?? null,                    // 10
            // Permanent Teeth (6 fields)
            $_POST['permanent_teeth_present'] ?? 0,              // 11
            $_POST['permanent_sound_teeth'] ?? 0,                // 12
            $_POST['decayed_teeth'] ?? 0,                        // 13
            $_POST['missing_teeth'] ?? 0,                        // 14
            $_POST['filled_teeth'] ?? 0,                         // 15
            $_POST['total_dmf_teeth'] ?? 0,                      // 16
            // Temporary Teeth (4 fields)
            $_POST['temporary_teeth_present'] ?? 0,              // 17
            $_POST['temporary_sound_teeth'] ?? 0,                // 18
            $_POST['decayed_temporary_teeth'] ?? 0,              // 19
            $_POST['filled_temporary_teeth'] ?? 0,               // 20
            // Total Teeth
            $_POST['total_teeth'] ?? 0,                          // 21
            // Tooth Status (2 fields)
            $_POST['tooth_number'] ?? null,                      // 22
            $_POST['tooth_status'] ?? null,                      // 23
            // Treatment (6 checkboxes + 1 text = 7)
            isset($_POST['extraction']) ? 1 : 0,                 // 24
            isset($_POST['oral_prophy']) ? 1 : 0,                // 25
            isset($_POST['permanent_filling']) ? 1 : 0,          // 26
            isset($_POST['temporary_filling']) ? 1 : 0,          // 27
            isset($_POST['sealant']) ? 1 : 0,                    // 28
            isset($_POST['others_treatment']) ? 1 : 0,           // 29
            $_POST['others_treatment_specify'] ?? null,          // 30
            // Additional Information (5 fields)
            $_POST['remarks'] ?? null,                           // 31
            $_POST['signature'] ?? null,                         // 32
            $recordDate,                                         // 33
            $_POST['attending_dentist'] ?? null,                 // 34
            $followUpDate                                        // 35
        ]);
        
        echo "<pre>Debug: Dental record created: " . ($result ? 'Success' : 'Failed') . "</pre>";
        
        $pdo->commit();
        echo "<pre>Debug: Transaction committed successfully!</pre>";

        // RBAC: Enhanced activity logging
        logUserActivity(
            'create_dental_record',
            "Created dental record for employee #$employee_number: {$_POST['surname']}, {$_POST['first_name']}",
            'dental_record',
            $patient_id
        );

        echo "<script>
            alert('Dental record saved successfully! Patient ID: $patient_id');
            window.location.href = 'employee-patientlist.php?type=faculty&success=1';
        </script>";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<pre>ERROR: " . $e->getMessage() . "</pre>";
        echo "<pre>Stack trace:\n" . $e->getTraceAsString() . "</pre>";
        error_log("Save dental error: " . $e->getMessage());
        
        echo "<script>
            alert('Error saving dental record: " . addslashes($e->getMessage()) . "');
            window.history.back();
        </script>";
    }
} else {
    echo "<pre>ERROR: Not a POST request</pre>";
    header('Location: dashfaculty.php');
    exit();
}
?>