<?php
session_start();
require 'db.php';
require 'auth_helper.php';

// RBAC: Require login
requireLogin();
checkSessionTimeout();

// Handle DELETE request
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['delete_id'])) {
    // RBAC: Only admins can delete
    requirePermission('delete_patient');
    
    $patient_id = intval($_GET['delete_id']);
    
    try {
        $pdo->beginTransaction();
        
        // Check if employee exists
        $checkSql = "SELECT id, firstname, surname FROM patient WHERE id = ? AND patient_type = 'employee'";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([$patient_id]);
        $employee = $stmt->fetch();
        
        if ($employee) {
            // Delete medical records (cascade should handle this, but being explicit)
            $deleteMedicalSql = "DELETE FROM medical_records WHERE patient_id = ?";
            $stmt = $pdo->prepare($deleteMedicalSql);
            $stmt->execute([$patient_id]);
            
            // Delete dental records
            $deleteDentalSql = "DELETE FROM dental_records WHERE patient_id = ?";
            $stmt = $pdo->prepare($deleteDentalSql);
            $stmt->execute([$patient_id]);
            
            // Delete emergency contacts
            $deleteEmergencySql = "DELETE FROM emergency_contacts WHERE patient_id = ?";
            $stmt = $pdo->prepare($deleteEmergencySql);
            $stmt->execute([$patient_id]);
            
            // Delete the employee record
            $deletePatientSql = "DELETE FROM patient WHERE id = ?";
            $stmt = $pdo->prepare($deletePatientSql);
            $stmt->execute([$patient_id]);
            
            $pdo->commit();
            
            $_SESSION['delete_success'] = "Employee record for " . $employee['firstname'] . " " . $employee['surname'] . " has been deleted successfully!";
        } else {
            $_SESSION['delete_error'] = "Employee not found!";
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Delete employee error: " . $e->getMessage());
        $_SESSION['delete_error'] = "Error deleting employee record: " . $e->getMessage();
    }
    
    header('Location: employee-patientlist.php?type=faculty');
    exit();
}

// Get the employee type from URL parameters
$employee_type = isset($_GET['type']) ? strtolower($_GET['type']) : '';

// Validate employee type
if (!in_array($employee_type, ['faculty', 'staff'])) {
    header('Location: dashfaculty.php');
    exit();
}

// Query employees from unified patient table
try {
    $sql = "SELECT 
                p.id as patient_id,
                p.patient_id as formatted_patient_id,
                p.employee_number,
                p.surname, 
                p.firstname, 
                p.middlename, 
                p.sex as gender,
                p.age,
                p.contact_no,
                p.created_at as appointment_date,
                DATE_FORMAT(p.created_at, '%h:%i %p') as appointment_time,
                p.college_department as college_name,
                'Employee' as course_name,
                '' as section
            FROM patient p
            WHERE p.patient_type = 'employee' 
            AND p.college_department IS NOT NULL
            ORDER BY p.surname, p.firstname";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Database error in employee-patientlist: " . $e->getMessage());
    $patients = array();
}

// If no patients found, show empty array
if (!$patients) {
    $patients = array();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo ucfirst($employee_type); ?> Patient Records | Eastern Samar State University</title>
  <meta name="description" content="Patient list for <?php echo ucfirst($employee_type); ?> at Eastern Samar State University" />
  
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: Inter, Arial, sans-serif;
      background-color: #E8F5E9;
      line-height: 1.5;
    }
    
    .dashboard-container {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      width: 100%;
    }
    
    .main-content {
      flex: 1;
      padding: 16px;
      margin-top: 24px;
    }
    
    .header {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 16px;
      margin-bottom: 24px;
    }
    
    .patient-list-header {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 16px;
      width: 100%;
      margin-bottom: 24px;
    }
    
    .patient-list-title {
      font-family: Jomhuria, serif;
      font-size: 32px;
      font-weight: 400;
      line-height: 32px;
      text-align: center;
      color: #000000;
    }
    
    .course-info {
      font-family: Inter, Arial, sans-serif;
      font-size: 18px;
      font-weight: 600;
      color: #054d00;
      margin-bottom: 10px;
    }
    
    .back-button {
      background-color: #054d00;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      margin-bottom: 10px;
    }
    
    .back-button:hover {
      background-color: #043800;
    }
    
    .search-container {
      position: relative;
      width: 100%;
      max-width: 300px;
    }
    
    .search-input {
      width: 100%;
      padding: 8px 16px 8px 50px;
      font-size: 16px;
      font-family: Inter, Arial, sans-serif;
      line-height: 24px;
      color: #00000066;
      background-color: #d9d9d9;
      border: none;
      border-radius: 5px;
      outline: none;
    }
    
    .search-icon {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      width: 20px;
      height: 20px;
    }
    
    .patient-table-container {
      width: 100%;
      overflow-x: auto;
      margin-top: 24px;
    }
    
    .patient-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 800px;
    }
    
    .table-header {
      background-color: transparent;
    }
    
    .table-header th {
      padding: 12px 8px;
      font-family: Inter, Arial, sans-serif;
      font-size: 16px;
      font-weight: 400;
      line-height: 20px;
      text-align: center;
      color: #0000007f;
      border-bottom: 2px solid #000000;
    }
    
    .table-row {
      border-bottom: 2px solid #000000;
    }
    
    .table-row td {
      padding: 12px 8px;
      font-family: Inter, Arial, sans-serif;
      font-size: 16px;
      font-weight: 400;
      line-height: 20px;
      text-align: center;
      color: #000000;
    }
    
    .action-buttons {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 8px;
    }
    
    .action-btn {
      width: 28px;
      height: 28px;
      border: none;
      background: transparent;
      cursor: pointer;
      padding: 0;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .action-btn img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }
    
    .action-btn:hover {
      transform: scale(1.1);
      transition: transform 0.2s ease;
    }
    
    .action-btn:active {
      transform: scale(0.95);
    }
    
    .success-message {
      background-color: #d4edda;
      border: 1px solid #c3e6cb;
      color: #155724;
      padding: 12px;
      border-radius: 5px;
      margin-bottom: 20px;
      text-align: center;
    }
    
    .error-message {
      background-color: #f8d7da;
      border: 1px solid #f5c6cb;
      color: #721c24;
      padding: 12px;
      border-radius: 5px;
      margin-bottom: 20px;
      text-align: center;
    }
    
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
      background-color: white;
      margin: 15% auto;
      padding: 20px;
      border-radius: 8px;
      width: 90%;
      max-width: 400px;
      text-align: center;
    }
    
    .modal-buttons {
      display: flex;
      gap: 10px;
      justify-content: center;
      margin-top: 20px;
    }
    
    .modal-btn {
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
    }
    
    .modal-btn-confirm {
      background-color: #e74c3c;
      color: white;
    }
    
    .modal-btn-cancel {
      background-color: #95a5a6;
      color: white;
    }
    
    @media (min-width: 768px) {
      .patient-list-header {
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
      }
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    <main class="main-content">
      <button class="back-button" style="font-size: 20px" onclick="goBackToDashboard()">←</button>
      
      <?php if (isset($_SESSION['delete_success'])): ?>
        <div class="success-message">
          ✓ <?php echo $_SESSION['delete_success']; unset($_SESSION['delete_success']); ?>
        </div>
      <?php endif; ?>
      
      <?php if (isset($_SESSION['delete_error'])): ?>
        <div class="error-message">
          ✗ <?php echo $_SESSION['delete_error']; unset($_SESSION['delete_error']); ?>
        </div>
      <?php endif; ?>
      
      <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
        <div class="success-message">
          ✓ Employee record successfully added to the database!
        </div>
      <?php endif; ?>
      
      <section class="patient-list-header">
        <div>
          <h3 class="patient-list-title">Patient List</h3>
          <div class="course-info"><?php echo ucfirst($employee_type); ?> Members</div>
          <div class="course-info">Total: <?php echo count($patients); ?> records</div>
        </div>
        <div class="search-container">
          <img src="image/loupe.png" alt="Search icon" class="search-icon" />
          <input type="search" class="search-input" placeholder="Search Employee" aria-label="Search employees" />
        </div>
      </section>
      
      <div class="patient-table-container">
        <table class="patient-table" role="table">
          <thead class="table-header">
            <tr>
              <th scope="col">Patient ID</th>
              <th scope="col">Employee ID</th>
              <th scope="col">Last Name</th>
              <th scope="col">First Name</th>
              <th scope="col">Middle Name</th>
              <th scope="col">Gender</th>
              <th scope="col">Appointment Date</th>
              <th scope="col">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($patients) > 0): ?>
                <?php foreach ($patients as $patient): ?>
                    <tr class="table-row">
                        <td><?php echo htmlspecialchars($patient['formatted_patient_id'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($patient['employee_number']); ?></td>
                        <td><?php echo htmlspecialchars($patient['surname']); ?></td>
                        <td><?php echo htmlspecialchars($patient['firstname']); ?></td>
                        <td><?php echo htmlspecialchars($patient['middlename']); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($patient['gender'])); ?></td>
                        <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($patient['appointment_date']))); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="view-employee.php?id=<?php echo $patient['patient_id']; ?>" class="action-btn">
                                    <img src="image/view.png" alt="View" />
                                </a>
                                <button class="action-btn" onclick="updateEmployee(<?php echo $patient['patient_id']; ?>)">
                                    <img src="image/update.png" alt="Update" />
                                </button>
                                
                                <?php if (canDelete()): ?>
                                <button class="action-btn" aria-label="Delete employee record" 
                                        onclick="confirmDelete(<?php echo $patient['patient_id']; ?>, '<?php echo htmlspecialchars(addslashes($patient['firstname'] . ' ' . $patient['surname'])); ?>')">
                                    <img src="image/trash.png" alt="Delete" />
                                </button>
                                <?php else: ?>
                                <span style="color: #999; font-size: 11px; font-style: italic;">Admin only</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr class="table-row">
                    <td colspan="8" style="text-align: center; padding: 20px;">
                        No <?php echo $employee_type; ?> records found.
                    </td>
                </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <h3>Confirm Delete</h3>
      <p id="deleteMessage">Are you sure you want to delete this employee record?</p>
      <div class="modal-buttons">
        <button class="modal-btn modal-btn-cancel" onclick="closeDeleteModal()">Cancel</button>
        <button class="modal-btn modal-btn-confirm" onclick="executeDelete()">Delete</button>
      </div>
    </div>
  </div>

  <script>
    let deleteEmployeeId = null;
    
    function goBackToDashboard() {
      window.location.href = 'dashfaculty.php';
    }
    
    const searchInput = document.querySelector('.search-input');
    const tableRows = document.querySelectorAll('.table-row');
    
    searchInput.addEventListener('input', function(e) {
      const searchTerm = e.target.value.toLowerCase();
      
      tableRows.forEach(row => {
        const rowText = row.textContent.toLowerCase();
        if (rowText.includes(searchTerm)) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
    });

    function updateEmployee(patientId) {
      const modal = document.createElement('div');
      modal.style.cssText = `
          position: fixed;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          background: rgba(0,0,0,0.5);
          display: flex;
          justify-content: center;
          align-items: center;
          z-index: 1000;
      `;
      
      modal.innerHTML = `
          <div style="background: white; padding: 20px; border-radius: 8px; text-align: center;">
              <h3>Select Visit Type</h3>
              <button onclick="selectVisitType('medical', ${patientId})" style="margin: 10px; padding: 10px 20px; border-radius: 10px; background-color: #054d00; color: white; border: none; cursor: pointer;">Medical</button>
              <button onclick="selectVisitType('dental', ${patientId})" style="margin: 10px; padding: 10px 20px; border-radius: 10px; background-color: #054d00; color: white; border: none; cursor: pointer;">Dental</button>
              <br>
              <button onclick="closeModal()" style="margin-top: 10px; padding: 5px 15px; background-color: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer;">Cancel</button>
          </div>
      `;
      
      document.body.appendChild(modal);
    }

    function selectVisitType(type, patientId) {
        window.location.href = 'update-employee.php?id=' + patientId + '&visit_type=' + type;
    }

    function closeModal() {
        const modal = document.querySelector('div[style*="position: fixed"]');
        if (modal) modal.remove();
    }

    function confirmDelete(employeeId, employeeName) {
      deleteEmployeeId = employeeId;
      document.getElementById('deleteMessage').innerHTML = 
        'Are you sure you want to delete the record for <strong>' + employeeName + '</strong>?<br>' +
        '<small style="color: #e74c3c;">This will also delete all medical and dental records.</small>';
      document.getElementById('deleteModal').style.display = 'block';
    }

    function closeDeleteModal() {
      document.getElementById('deleteModal').style.display = 'none';
      deleteEmployeeId = null;
    }

    function executeDelete() {
      if (deleteEmployeeId) {
        window.location.href = 'employee-patientlist.php?type=faculty&action=delete&delete_id=' + deleteEmployeeId;
      }
    }

    window.onclick = function(event) {
      const modal = document.getElementById('deleteModal');
      if (event.target == modal) {
        closeDeleteModal();
      }
    }
  </script>
</body>
</html>