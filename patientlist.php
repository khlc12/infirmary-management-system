<?php
session_start();
require 'auth_helper.php';

// Require login - automatic redirect if not logged in
requireLogin();

// Check session timeout (optional but recommended)
checkSessionTimeout();

// Include database connection
include 'db.php';

// Get the course and college from URL parameters
$course = isset($_GET['course']) ? urldecode($_GET['course']) : '';
$college = isset($_GET['college']) ? urldecode($_GET['college']) : '';

// Store college in session for navigation
if (!empty($college)) {
    $_SESSION['current_college'] = $college;
}

// Query patients from database
try {
    if (!empty($course) && !empty($college)) {
        // Get specific course and college patients
        // FIXED: Changed column names to match database schema
        $sql = "SELECT 
                    p.patient_id, 
                    p.section, 
                    p.surname, 
                    p.firstname, 
                    p.middlename, 
                    p.sex as gender,
                    p.created_at as appointment_date,
                    DATE_FORMAT(p.created_at, '%h:%i%p') as appointment_time,
                    c.name as college_name, 
                    cr.name as course_name
                FROM patient p
                JOIN college c ON p.college_id = c.college_id
                JOIN course cr ON p.course_id = cr.course_id
                WHERE cr.name = :course AND c.name = :college
                ORDER BY p.surname, p.firstname";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':course', $course);
        $stmt->bindParam(':college', $college);
        $stmt->execute();
        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else if (!empty($college)) {
        // Get all patients from a college
        // FIXED: Changed table name and column names
        $sql = "SELECT 
                    p.patient_id, 
                    p.section, 
                    p.surname, 
                    p.firstname, 
                    p.middlename, 
                    p.sex as gender,
                    p.created_at as appointment_date,
                    DATE_FORMAT(p.created_at, '%h:%i%p') as appointment_time,
                    c.name as college_name, 
                    cr.name as course_name
                FROM patient p
                JOIN college c ON p.college_id = c.college_id
                JOIN course cr ON p.course_id = cr.course_id
                WHERE c.name = :college
                ORDER BY cr.name, p.surname, p.firstname";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':college', $college);
        $stmt->execute();
        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        // Get all patients
        // FIXED: Changed table name and column names
        $sql = "SELECT 
                    p.patient_id, 
                    p.section, 
                    p.surname, 
                    p.firstname, 
                    p.middlename, 
                    p.sex as gender,
                    p.created_at as appointment_date,
                    DATE_FORMAT(p.created_at, '%h:%i%p') as appointment_time,
                    c.name as college_name, 
                    cr.name as course_name
                FROM patient p
                JOIN college c ON p.college_id = c.college_id
                JOIN course cr ON p.course_id = cr.course_id
                ORDER BY c.name, cr.name, p.surname, p.firstname";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log("Database error in patientlist: " . $e->getMessage());
    $patients = array();
}

// Debug: Check if patients are found
error_log("Patients found: " . count($patients));
if (count($patients) > 0) {
    error_log("First patient: " . print_r($patients[0], true));
}

// If no patients found, show empty array
if (!$patients) {
    $patients = array();
}

// Handle employee queries (Faculty/Staff)
if (!empty($college) && ($college === 'Faculty' || $college === 'Staff')) {
    $sql = "SELECT 
                p.patient_id, 
                p.surname, 
                p.firstname, 
                p.middlename, 
                p.sex as gender,
                p.created_at as appointment_date,
                DATE_FORMAT(p.created_at, '%h:%i%p') as appointment_time,
                p.college_department as college_name,
                'Employee' as course_name,
                '' as section
            FROM patient p
            WHERE p.patient_type = 'employee'
            ORDER BY p.surname, p.firstname";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Patient Records Dashboard | <?php echo htmlspecialchars($course); ?> | Eastern Samar State University</title>
  <meta name="description" content="Patient list for <?php echo htmlspecialchars($course); ?> at Eastern Samar State University" />
  <meta name="keywords" content="patient records, healthcare dashboard, medical management, <?php echo htmlspecialchars($course); ?>" />
  
  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="website" />
  <meta property="og:title" content="Patient Records Dashboard | <?php echo htmlspecialchars($course); ?> | Eastern Samar State University" />
  <meta property="og:description" content="Patient list for <?php echo htmlspecialchars($course); ?> at Eastern Samar State University" />
  
  <style>
    /* Reset and base styles */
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
    
    /* Layout components */
    .dashboard-container {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      width: 100%;
    }
    
    .sidebar {
      background-color: #054d00;
      padding: 16px 12px;
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 30px;
    }
    
    .sidebar-title {
      font-family: Jomhuria, serif;
      font-size: 32px;
      font-weight: 400;
      line-height: 32px;
      text-align: center;
      color: #ffffff;
      margin-bottom: 20px;
    }
    
    .sidebar-divider {
      width: 100%;
      height: 1px;
      background-color: #ffffff;
    }
    
    .sidebar-nav {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      width: 100%;
    }
    
    .nav-dashboard {
      font-family: Inter, Arial, sans-serif;
      font-size: 20px;
      font-weight: 700;
      font-style: italic;
      line-height: 25px;
      text-align: center;
      color: #ffffff;
      margin-bottom: 6px;
    }
    
    .nav-student {
      font-family: Inter, Arial, sans-serif;
      font-size: 16px;
      font-weight: 700;
      font-style: italic;
      line-height: 20px;
      text-align: center;
      color: #ffffff;
      margin-right: 30px;
    }
    
    .nav-faculty {
      font-family: Inter, Arial, sans-serif;
      font-size: 16px;
      font-weight: 700;
      font-style: italic;
      line-height: 20px;
      text-align: center;
      color: #ffffff;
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
    
    .welcome-section {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 16px;
      width: 100%;
    }
    
    .welcome-title {
      font-family: Jomhuria, serif;
      font-size: 48px;
      font-weight: 400;
      line-height: 48px;
      text-align: center;
      color: #000000;
    }
    
    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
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
    
    /* Interactive states */
    .action-btn:hover {
      transform: scale(1.1);
      transition: transform 0.2s ease;
    }
    
    .action-btn:active {
      transform: scale(0.95);
    }
    
    .search-input:focus {
      outline: 2px solid #054d00;
      outline-offset: 2px;
    }
    
    /* Responsive media queries */
    @media (min-width: 640px) {
      .sidebar-title {
        font-size: 48px;
        line-height: 48px;
      }
      
      .nav-dashboard {
        font-size: 24px;
        line-height: 30px;
      }
      
      .nav-student, .nav-faculty {
        font-size: 18px;
        line-height: 22px;
      }
      
      .welcome-title {
        font-size: 64px;
        line-height: 64px;
      }
      
      .patient-list-title {
        font-size: 48px;
        line-height: 48px;
      }
      
      .search-input {
        font-size: 18px;
      }
      
      .table-header th {
        font-size: 18px;
        line-height: 22px;
      }
      
      .table-row td {
        font-size: 18px;
        line-height: 22px;
      }
    }
    
    @media (min-width: 768px) {
      .dashboard-container {
        flex-direction: row;
      }
      
      .sidebar {
        width: 18%;
        min-height: 100vh;
        padding: 126px 12px;
      }
      
      .sidebar-title {
        font-size: 56px;
        line-height: 56px;
      }
      
      .main-content {
        flex: 1;
        padding: 30px;
        margin-top: 0;
      }
      
      .header {
        flex-direction: row;
        justify-content: space-between;
        align-items: flex-start;
      }
      
      .welcome-section {
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
      }
      
      .patient-list-header {
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
      }
      
      .search-container {
        max-width: 266px;
      }
      
      .user-avatar {
        width: 50px;
        height: 50px;
      }
    }
    
    @media (min-width: 1024px) {
      .sidebar-title {
        font-size: 64px;
        line-height: 64px;
      }
      
      .nav-dashboard {
        font-size: 32px;
        line-height: 39px;
      }
      
      .nav-student, .nav-faculty {
        font-size: 20px;
        line-height: 25px;
      }
      
      .welcome-title {
        font-size: 96px;
        line-height: 96px;
      }
      
      .patient-list-title {
        font-size: 64px;
        line-height: 64px;
      }
      
      .search-input {
        font-size: 20px;
        padding: 12px 20px 12px 62px;
      }
      
      .search-icon {
        width: 24px;
        height: 24px;
        left: 20px;
      }
      
      .table-header th {
        font-size: 20px;
        line-height: 24px;
        padding: 16px 12px;
      }
      
      .table-row td {
        font-size: 20px;
        line-height: 25px;
        padding: 16px 12px;
      }
      
      .action-btn {
        width: 32px;
        height: 32px;
      }
      
      .action-buttons {
        gap: 10px;
      }
    }
    
    @media (max-width: 767px) {
      .patient-table {
        font-size: 14px;
      }
      
      .table-header th,
      .table-row td {
        padding: 8px 4px;
        font-size: 14px;
      }
      
      .action-btn {
        width: 24px;
        height: 24px;
      }
      
      .action-buttons {
        gap: 4px;
      }
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    
    <main class="main-content">
      <button class="back-button" style="font-size: 20px" onclick="goBackToDashboard()">←</button>
      
      <section class="patient-list-header">
        <div>
          <h3 class="patient-list-title">Patient List</h3>
          <?php if (!empty($course)): ?>
            <div class="course-info">Course: <?php echo htmlspecialchars($course); ?></div>
            <?php if (!empty($college)): ?>
              <div class="course-info">College: <?php echo htmlspecialchars($college); ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <div class="search-container">
          <img src="image/loupe.png" alt="Search icon" class="search-icon" />
          <input type="search" class="search-input" placeholder="Search Patient" aria-label="Search patients" />
        </div>
      </section>
      
      <div class="patient-table-container">
        <table class="patient-table" role="table">
          <thead class="table-header">
            <tr>
              <th scope="col">Patient ID</th>
              <th scope="col">Section</th>
              <th scope="col">Last Name</th>
              <th scope="col">First Name</th>
              <th scope="col">Middle Name</th>
              <th scope="col">Gender</th>
              <th scope="col">Appointment Date</th>
              <th scope="col">Appointment Time</th>
              <th scope="col">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($patients) > 0): ?>
                <?php foreach ($patients as $patient): ?>
                    <tr class="table-row">
                        <td><?php echo htmlspecialchars($patient['patient_id']); ?></td>
                        <td><?php echo htmlspecialchars($patient['section'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($patient['surname']); ?></td>
                        <td><?php echo htmlspecialchars($patient['firstname']); ?></td>
                        <td><?php echo htmlspecialchars($patient['middlename'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($patient['gender'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars($patient['appointment_date'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($patient['appointment_time'] ?? 'N/A'); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="action-btn" aria-label="View patient record" onclick="viewPatient('<?php echo $patient['patient_id']; ?>')">
                                    <img src="image/view.png" alt="View" />
                                </button>
                                <button class="action-btn" aria-label="Update patient record" onclick="updatePatient('<?php echo $patient['patient_id']; ?>')">
                                    <img src="image/update.png" alt="Update" />
                                </button>
                                <button class="action-btn" aria-label="Delete patient record" onclick="deletePatient('<?php echo $patient['patient_id']; ?>')">
                                    <img src="image/trash.png" alt="Delete" />
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr class="table-row">
                    <td colspan="9" style="text-align: center; padding: 20px;">No patients found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
        </table>
      </div>
    </main>
  </div>

  <script>
    // Function to navigate back to dashboard using session
    function goBackToDashboard() {
      window.location.href = 'dashcourse.php';
    }
    
    // Search functionality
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
    
    // Action button functionality
    document.querySelectorAll('.action-btn').forEach(btn => {
      btn.addEventListener('click', function(e) {
        const action = this.getAttribute('aria-label');
        const row = this.closest('.table-row');
        const patientId = row.cells[0].textContent;
        
        console.log(`${action} for Patient ID: ${patientId}`);
        
        // Add visual feedback
        this.style.transform = 'scale(0.9)';
        setTimeout(() => {
          this.style.transform = '';
        }, 150);
      });
    });

    function viewPatient(patientId) {
        console.log('Viewing patient ID:', patientId);
        window.location.href = 'view_patient.php?id=' + patientId;
    }

    function updatePatient(patientId) {
      console.log('Updating patient ID:', patientId);
      
      // Create custom modal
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
              <button onclick="selectVisitType('medical', '${patientId}')" style="margin: 10px; padding: 10px 20px; border-radius: 10px;">Medical</button>
              <button onclick="selectVisitType('dental', '${patientId}')" style="margin: 10px; padding: 10px 20px; border-radius: 10px;">Dental</button>
              <br>
              <button onclick="closeModal()" style="margin-top: 10px; padding: 5px 15px;">Cancel</button>
          </div>
      `;
      
      document.body.appendChild(modal);
    }

    function selectVisitType(type, patientId) {
        window.location.href = 'update-patient.php?id=' + patientId + '&visit_type=' + type;
    }

    function closeModal() {
        const modal = document.querySelector('div[style*="position: fixed"]');
        if (modal) modal.remove();
    }

    function deletePatient(patientId) {
      if (confirm('Are you sure you want to delete this patient record?')) {
        // AJAX call to delete patient
        fetch('delete-patient.php?id=' + patientId, {
          method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert('Patient record deleted successfully');
            location.reload();
          } else {
            alert('Error deleting patient record: ' + data.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('Error deleting patient record');
        });
      }
    }
  </script>
</body>
</html>