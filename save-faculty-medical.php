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
        echo "<pre>Debug: Starting form processing...</pre>";
        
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
        
        // Step 3: Insert medical record
        echo "<pre>Debug: Creating medical record...</pre>";
        
        // Prepare the date value
        $recordDate = !empty($_POST['date']) ? $_POST['date'] : date('Y-m-d');
        
        $medicalSql = "INSERT INTO medical_records (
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
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($medicalSql);
        $result = $stmt->execute([
            $patient_id,                                          // 1
            // Past Medical History (8 checkboxes + 1 text = 9)
            isset($_POST['past_hypertension']) ? 1 : 0,          // 2
            isset($_POST['past_diabetes']) ? 1 : 0,              // 3
            isset($_POST['past_cardiovascular']) ? 1 : 0,        // 4
            isset($_POST['past_cancer']) ? 1 : 0,                // 5
            isset($_POST['past_thyroid']) ? 1 : 0,               // 6
            isset($_POST['past_asthma']) ? 1 : 0,                // 7
            isset($_POST['past_operations']) ? 1 : 0,            // 8
            isset($_POST['past_allergies']) ? 1 : 0,             // 9
            $_POST['past_others'] ?? null,                       // 10
            // Present Medical History (8 checkboxes + 1 text = 9)
            isset($_POST['present_hypertension']) ? 1 : 0,       // 11
            isset($_POST['present_diabetes']) ? 1 : 0,           // 12
            isset($_POST['present_cardiovascular']) ? 1 : 0,     // 13
            isset($_POST['present_cancer']) ? 1 : 0,             // 14
            isset($_POST['present_thyroid']) ? 1 : 0,            // 15
            isset($_POST['present_asthma']) ? 1 : 0,             // 16
            isset($_POST['present_operations']) ? 1 : 0,         // 17
            isset($_POST['present_allergies']) ? 1 : 0,          // 18
            $_POST['present_others'] ?? null,                    // 19
            // Family History (7 checkboxes + 1 text = 8) - FIXED: Added family_allergies
            isset($_POST['family_hypertension']) ? 1 : 0,        // 20
            isset($_POST['family_diabetes']) ? 1 : 0,            // 21
            isset($_POST['family_cardiovascular']) ? 1 : 0,      // 22
            isset($_POST['family_cancer']) ? 1 : 0,              // 23
            isset($_POST['family_thyroid']) ? 1 : 0,             // 24
            isset($_POST['family_asthma']) ? 1 : 0,              // 25
            isset($_POST['family_allergies']) ? 1 : 0,           // 26 - THIS WAS MISSING!
            $_POST['family_others'] ?? null,                     // 27
            // Current Medications
            $_POST['current_medications'] ?? null,               // 28
            // Vital Signs (7 fields)
            $_POST['bp'] ?? null,                                // 29
            $_POST['hr'] ?? null,                                // 30
            $_POST['rr'] ?? null,                                // 31
            $_POST['temperature'] ?? null,                       // 32
            $_POST['height'] ?? null,                            // 33
            $_POST['weight'] ?? null,                            // 34
            $_POST['bmi'] ?? null,                               // 35
            // Additional Info (3 fields)
            $_POST['remarks'] ?? null,                           // 36
            $_POST['signature'] ?? null,                         // 37
            $recordDate                                          // 38
        ]);
        
        echo "<pre>Debug: Medical record created: " . ($result ? 'Success' : 'Failed') . "</pre>";
        
        $pdo->commit();
        echo "<pre>Debug: Transaction committed successfully!</pre>";

        // RBAC: Enhanced activity logging
        logUserActivity(
            'create_medical_record',
            "Created medical record for employee #$employee_number: {$_POST['surname']}, {$_POST['first_name']}",
            'medical_record',
            $patient_id
        );

        echo "<script>
            alert('Medical record saved successfully! Patient ID: $patient_id');
            window.location.href = 'employee-patientlist.php?type=faculty&success=1';
        </script>";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<pre>ERROR: " . $e->getMessage() . "</pre>";
        echo "<pre>Stack trace:\n" . $e->getTraceAsString() . "</pre>";
        error_log("Save medical error: " . $e->getMessage());
        
        echo "<script>
            alert('Error saving medical record: " . addslashes($e->getMessage()) . "');
            window.history.back();
        </script>";
    }
} else {
    echo "<pre>ERROR: Not a POST request</pre>";
    header('Location: dashfaculty.php');
    exit();
}
?>