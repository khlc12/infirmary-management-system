<?php
session_start();
require 'auth_helper.php';
require 'db.php';

// Require login
requireLogin();

// Check appropriate permission
requirePermission('create_medical_records'); // or 'create_dental_records'

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $patient_id = $_POST['patient_id'];
        $visit_type = $_POST['visit_type'];
        
        // Begin transaction
        $pdo->beginTransaction();

        if ($visit_type === 'medical') {
            // Insert medical visit record
            $sql = "INSERT INTO medical_records (
                patient_id, 
                bp, hr, rr, temperature, height, weight, bmi,
                current_medications, remarks, signature, date
            ) VALUES (
                :patient_id,
                :bp, :hr, :rr, :temperature, :height, :weight, :bmi,
                :current_medications, :remarks, :signature, :date
            )";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':patient_id', $patient_id);
            $stmt->bindParam(':bp', $_POST['bp']);
            $stmt->bindParam(':hr', $_POST['hr']);
            $stmt->bindParam(':rr', $_POST['rr']);
            $stmt->bindParam(':temperature', $_POST['temperature']);
            $stmt->bindParam(':height', $_POST['height']);
            $stmt->bindParam(':weight', $_POST['weight']);
            
            // Calculate BMI if height and weight are provided
            $bmi = null;
            if (!empty($_POST['height']) && !empty($_POST['weight'])) {
                $height_m = floatval($_POST['height']) / 100;
                $weight_kg = floatval($_POST['weight']);
                if ($height_m > 0) {
                    $bmi = number_format($weight_kg / ($height_m * $height_m), 2);
                }
            }
            $stmt->bindParam(':bmi', $bmi);
            
            $stmt->bindParam(':current_medications', $_POST['current_medications']);
            $stmt->bindParam(':remarks', $_POST['remarks']);
            $stmt->bindParam(':signature', $_POST['signature']);
            $stmt->bindParam(':date', $_POST['visit_date']);
            
        } else {
            // Insert dental visit record
            $sql = "INSERT INTO dental_records (
                patient_id, oral_exam_date,
                dental_caries, gingivitis, debris, calculus,
                permanent_teeth_present, decayed_teeth, missing_teeth,
                filled_teeth, total_dmf_teeth,
                tooth_number, tooth_status, extraction, oral_prophy,
                permanent_filling, sealant,
                remarks, signature, date
            ) VALUES (
                :patient_id, :oral_exam_date,
                :dental_caries, :gingivitis, :debris, :calculus,
                :permanent_teeth_present, :decayed_teeth, :missing_teeth,
                :filled_teeth, :total_dmf_teeth,
                :tooth_number, :status, :extraction, :oral_prophy,
                :permanent_filling, :sealant,
                :remarks, :signature, :date
            )";
            
            $stmt = $pdo->prepare($sql);
            
            // Bind dental parameters
            $stmt->bindParam(':patient_id', $patient_id);
            $stmt->bindParam(':oral_exam_date', $_POST['oral_exam_date']);
            
            // Oral Health Status - Part A
            $stmt->bindValue(':dental_caries', isset($_POST['dental_caries']) ? 1 : 0);
            $stmt->bindValue(':gingivitis', isset($_POST['gingivitis']) ? 1 : 0);
            $stmt->bindValue(':debris', isset($_POST['debris']) ? 1 : 0);
            $stmt->bindValue(':calculus', isset($_POST['calculus']) ? 1 : 0);
            
            // Tooth Count
            $stmt->bindParam(':permanent_teeth_present', $_POST['permanent_teeth_present']);
            $stmt->bindParam(':decayed_teeth', $_POST['decayed_teeth']);
            $stmt->bindParam(':missing_teeth', $_POST['missing_teeth']);
            $stmt->bindParam(':filled_teeth', $_POST['filled_teeth']);
            $stmt->bindParam(':total_dmf_teeth', $_POST['total_dmf_teeth']);
            
            // Treatment Information
            $tooth_number = !empty($_POST['tooth_number']) ? $_POST['tooth_number'] : null;
            $stmt->bindParam(':tooth_number', $tooth_number);
            
            $status = !empty($_POST['status']) ? $_POST['status'] : null;
            $stmt->bindParam(':status', $status);
            
            $stmt->bindValue(':extraction', isset($_POST['extraction']) ? 1 : 0);
            $stmt->bindValue(':oral_prophy', isset($_POST['oral_prophy']) ? 1 : 0);
            $stmt->bindValue(':permanent_filling', isset($_POST['permanent_filling']) ? 1 : 0);
            $stmt->bindValue(':sealant', isset($_POST['sealant']) ? 1 : 0);
            
            // Additional Information
            $dental_remarks = !empty($_POST['dental_remarks']) ? $_POST['dental_remarks'] : null;
            $stmt->bindParam(':remarks', $dental_remarks);
            
            $stmt->bindParam(':signature', $_POST['signature']);
            $stmt->bindParam(':date', $_POST['visit_date']);
        }

        $stmt->execute();
        
        // Commit transaction
        $pdo->commit();

        // RBAC: Enhanced activity logging
        $record_type = $visit_type === 'medical' ? 'medical visit' : 'dental visit';
        logUserActivity(
            'update_patient_record',
            "Added new $record_type for patient ID: $patient_id",
            $visit_type . '_visit',
            $patient_id
        );

        echo "<script>
            alert('Employee visit record added successfully!');
            window.location.href = 'employee-patientlist.php?type=faculty&success=1';
        </script>";
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error_message = addslashes($e->getMessage());
        echo "<script>
            alert('Error adding visit record: {$error_message}');
            window.history.back();
        </script>";
        error_log("Employee update error: " . $e->getMessage());
    }
} else {
    header("Location: employee-patientlist.php?type=faculty");
    exit();
}
?>