<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = $_POST['patient_id'] ?? '';
    $visit_type = $_POST['visit_type'] ?? '';
    
    if (empty($patient_id)) {
        die("Error: Patient ID is required");
    }
    
    try {
        // Get the numeric ID from the patient table
        $id_sql = "SELECT id FROM patient WHERE patient_id = :patient_id";
        $id_stmt = $pdo->prepare($id_sql);
        $id_stmt->bindParam(':patient_id', $patient_id, PDO::PARAM_STR);
        $id_stmt->execute();
        $patient_data = $id_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$patient_data) {
            die("Error: Patient not found");
        }
        
        $numeric_patient_id = $patient_data['id'];
        
        if ($visit_type === 'medical') {
            // Insert medical record
            $medical_sql = "INSERT INTO medical_records (
                patient_id,
                bp,
                hr,
                rr,
                temperature,
                height,
                weight,
                bmi,
                remarks,
                signature,
                date
            ) VALUES (
                :patient_id,
                :bp,
                :hr,
                :rr,
                :temperature,
                :height,
                :weight,
                :bmi,
                :remarks,
                :signature,
                :date
            )";
            
            $stmt = $pdo->prepare($medical_sql);
            
            // Calculate BMI if height and weight are provided
            $height = !empty($_POST['height']) ? floatval($_POST['height']) : 0;
            $weight = !empty($_POST['weight']) ? floatval($_POST['weight']) : 0;
            $bmi = '';
            
            if ($height > 0 && $weight > 0) {
                $height_m = $height / 100; // Convert cm to meters
                $bmi = round($weight / ($height_m * $height_m), 2);
            }
            
            // Combine all remarks
            $remarks = '';
            if (!empty($_POST['diagnosis_findings'])) {
                $remarks .= "Diagnosis/Findings: " . $_POST['diagnosis_findings'] . "\n\n";
            }
            if (!empty($_POST['treatment_plan'])) {
                $remarks .= "Treatment Plan: " . $_POST['treatment_plan'] . "\n\n";
            }
            if (!empty($_POST['remarks'])) {
                $remarks .= "Remarks: " . $_POST['remarks'];
            }
            
            $stmt->bindParam(':patient_id', $numeric_patient_id, PDO::PARAM_INT);
            $stmt->bindValue(':bp', $_POST['bp'] ?? null);
            $stmt->bindValue(':hr', $_POST['hr'] ?? null);
            $stmt->bindValue(':rr', $_POST['rr'] ?? null);
            $stmt->bindValue(':temperature', $_POST['temperature'] ?? null);
            $stmt->bindValue(':height', $_POST['height'] ?? null);
            $stmt->bindValue(':weight', $_POST['weight'] ?? null);
            $stmt->bindValue(':bmi', $bmi);
            $stmt->bindValue(':remarks', $remarks);
            $stmt->bindValue(':signature', $_POST['signature'] ?? null);
            $stmt->bindValue(':date', date('Y-m-d'));
            
            $stmt->execute();
            
            $_SESSION['success_message'] = "Medical record updated successfully!";
            
        } else if ($visit_type === 'dental') {
            // Insert dental record - matching your database schema exactly
            $dental_sql = "INSERT INTO dental_records (
                patient_id,
                oral_exam_date,
                dental_caries,
                gingivitis,
                debris,
                calculus,
                abnormal_growth,
                cleft_lip,
                others_condition,
                others_specify,
                permanent_teeth_present,
                permanent_sound_teeth,
                decayed_teeth,
                missing_teeth,
                filled_teeth,
                total_dmf_teeth,
                temporary_teeth_present,
                temporary_sound_teeth,
                decayed_temporary_teeth,
                filled_temporary_teeth,
                total_teeth,
                tooth_number,
                tooth_status,
                extraction,
                oral_prophy,
                permanent_filling,
                temporary_filling,
                sealant,
                others_treatment,
                others_treatment_specify,
                remarks,
                signature,
                date,
                attending_dentist,
                follow_up_date
            ) VALUES (
                :patient_id,
                :oral_exam_date,
                :dental_caries,
                :gingivitis,
                :debris,
                :calculus,
                :abnormal_growth,
                :cleft_lip,
                :others_condition,
                :others_specify,
                :permanent_teeth_present,
                :permanent_sound_teeth,
                :decayed_teeth,
                :missing_teeth,
                :filled_teeth,
                :total_dmf_teeth,
                :temporary_teeth_present,
                :temporary_sound_teeth,
                :decayed_temporary_teeth,
                :filled_temporary_teeth,
                :total_teeth,
                :tooth_number,
                :tooth_status,
                :extraction,
                :oral_prophy,
                :permanent_filling,
                :temporary_filling,
                :sealant,
                :others_treatment,
                :others_treatment_specify,
                :remarks,
                :signature,
                :date,
                :attending_dentist,
                :follow_up_date
            )";
            
            $stmt = $pdo->prepare($dental_sql);
            
            $stmt->bindParam(':patient_id', $numeric_patient_id, PDO::PARAM_INT);
            $stmt->bindValue(':oral_exam_date', $_POST['oral_exam_date'] ?? date('Y-m-d'));
            $stmt->bindValue(':dental_caries', isset($_POST['dental_caries']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':gingivitis', isset($_POST['gingivitis']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':debris', isset($_POST['debris']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':calculus', isset($_POST['calculus']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':abnormal_growth', isset($_POST['abnormal_growth']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':cleft_lip', isset($_POST['cleft_lip']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':others_condition', isset($_POST['others_condition']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':others_specify', $_POST['others_specify'] ?? null);
            $stmt->bindValue(':permanent_teeth_present', $_POST['permanent_teeth_present'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':permanent_sound_teeth', $_POST['permanent_sound_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':decayed_teeth', $_POST['decayed_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':missing_teeth', $_POST['missing_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':filled_teeth', $_POST['filled_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':total_dmf_teeth', $_POST['total_dmf_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':temporary_teeth_present', $_POST['temporary_teeth_present'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':temporary_sound_teeth', $_POST['temporary_sound_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':decayed_temporary_teeth', $_POST['decayed_temporary_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':filled_temporary_teeth', $_POST['filled_temporary_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':total_teeth', $_POST['total_teeth'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':tooth_number', $_POST['tooth_number'] ?? null);
            $stmt->bindValue(':tooth_status', $_POST['tooth_status'] ?? null);
            $stmt->bindValue(':extraction', isset($_POST['extraction']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':oral_prophy', isset($_POST['oral_prophy']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':permanent_filling', isset($_POST['permanent_filling']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':temporary_filling', isset($_POST['temporary_filling']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':sealant', isset($_POST['sealant']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':others_treatment', isset($_POST['others_treatment']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':others_treatment_specify', $_POST['others_treatment_specify'] ?? null);
            $stmt->bindValue(':remarks', $_POST['dental_remarks'] ?? null);
            $stmt->bindValue(':signature', $_POST['signature'] ?? null);
            $stmt->bindValue(':date', date('Y-m-d'));
            $stmt->bindValue(':attending_dentist', $_POST['attending_physician'] ?? null);
            $stmt->bindValue(':follow_up_date', $_POST['follow_up_date'] ?? null);
            
            $stmt->execute();
            
            $_SESSION['success_message'] = "Dental record updated successfully!";
        }
        
        // Get patient info for redirect
        $patient_sql = "SELECT cr.name as course_name, c.name as college_name 
                       FROM patient p 
                       LEFT JOIN course cr ON p.course_id = cr.course_id
                       LEFT JOIN college c ON p.college_id = c.college_id
                       WHERE p.patient_id = :patient_id";
        $patient_stmt = $pdo->prepare($patient_sql);
        $patient_stmt->bindParam(':patient_id', $patient_id, PDO::PARAM_STR);
        $patient_stmt->execute();
        $patient_info = $patient_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Redirect back to view patient page
        header("Location: view_patient.php?id=" . urlencode($patient_id));
        exit();
        
    } catch (PDOException $e) {
        error_log("Error in save-update.php: " . $e->getMessage());
        die("Error updating record: " . $e->getMessage());
    }
} else {
    die("Invalid request method");
}
?>