<?php
// Test database connection and structure
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

try {
    require 'db.php';
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Test 1: Check if patient table exists
    echo "<h3>Test 1: Checking 'patient' table structure</h3>";
    $sql = "DESCRIBE patient";
    $stmt = $pdo->query($sql);
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test 2: Check for existing employee records
    echo "<h3>Test 2: Checking for existing employee records</h3>";
    $sql = "SELECT COUNT(*) as count FROM patient WHERE patient_type = 'employee'";
    $stmt = $pdo->query($sql);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total employee records: <strong>" . $result['count'] . "</strong></p>";
    
    // Test 3: Show sample employee records
    if ($result['count'] > 0) {
        echo "<h3>Test 3: Sample employee records</h3>";
        $sql = "SELECT id, patient_id, employee_number, firstname, surname, college_department, created_at 
                FROM patient WHERE patient_type = 'employee' LIMIT 5";
        $stmt = $pdo->query($sql);
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>ID</th><th>Patient ID</th><th>Employee #</th><th>Name</th><th>Department</th><th>Created At</th></tr>";
        foreach ($employees as $emp) {
            echo "<tr>";
            echo "<td>" . $emp['id'] . "</td>";
            echo "<td>" . ($emp['patient_id'] ?? 'N/A') . "</td>";
            echo "<td>" . $emp['employee_number'] . "</td>";
            echo "<td>" . $emp['firstname'] . " " . $emp['surname'] . "</td>";
            echo "<td>" . $emp['college_department'] . "</td>";
            echo "<td>" . $emp['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test 4: Check medical_records table
    echo "<h3>Test 4: Checking 'medical_records' table</h3>";
    $sql = "SELECT COUNT(*) as count FROM medical_records";
    $stmt = $pdo->query($sql);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total medical records: <strong>" . $result['count'] . "</strong></p>";
    
    // Test 5: Check dental_records table
    echo "<h3>Test 5: Checking 'dental_records' table</h3>";
    $sql = "SELECT COUNT(*) as count FROM dental_records";
    $stmt = $pdo->query($sql);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total dental records: <strong>" . $result['count'] . "</strong></p>";
    
    // Test 6: Check emergency_contacts table
    echo "<h3>Test 6: Checking 'emergency_contacts' table</h3>";
    $sql = "SELECT COUNT(*) as count FROM emergency_contacts";
    $stmt = $pdo->query($sql);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total emergency contacts: <strong>" . $result['count'] . "</strong></p>";
    
    // Test 7: Check for triggers
    echo "<h3>Test 7: Checking for auto-increment triggers</h3>";
    $sql = "SHOW TRIGGERS LIKE 'patient'";
    $stmt = $pdo->query($sql);
    $triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($triggers) > 0) {
        echo "<p style='color: green;'>✓ Found " . count($triggers) . " trigger(s) for patient table</p>";
        echo "<pre>";
        print_r($triggers);
        echo "</pre>";
    } else {
        echo "<p style='color: orange;'>⚠ No triggers found for patient table (patient_id may not auto-generate)</p>";
    }
    
    echo "<hr>";
    echo "<h3>Test Complete!</h3>";
    echo "<p><a href='employee-medical-form.php?type=Faculty'>Go to Medical Form</a></p>";
    echo "<p><a href='employee-patientlist.php?type=faculty'>Go to Patient List</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>

<style>
    body {
        font-family: Arial, sans-serif;
        padding: 20px;
        background-color: #f5f5f5;
    }
    
    table {
        background: white;
        margin: 10px 0;
    }
    
    th {
        background: #054d00;
        color: white;
        padding: 8px;
    }
    
    h2, h3 {
        color: #054d00;
    }
</style>