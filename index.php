<?php
// RBAC: Add at the very top
session_start();
require 'db.php';
require 'auth_helper.php';

// Require login - automatic redirect if not logged in
requireLogin();

// Check session timeout
checkSessionTimeout();

// Get current user info for welcome message
$current_user_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
$current_user_role = $_SESSION['role_name'] ?? 'Staff';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="dashbor.css">
  <script type="module" src="https://static.rocket.new/rocket-web.js?_cfg=https%3A%2F%2Ffrancinem3798back.builtwithrocket.new&_be=https%3A%2F%2Fapplication.rocket.new&_v=0.1.8"></script>
  <style>
    /* Welcome Message Styles */
    .welcome-container {
        margin-top: auto;
        padding: 20px 15px;
        background: linear-gradient(135deg, #054d00 0%, #0b6305 100%);
        border-radius: 8px;
        margin-left: 15px;
        margin-right: 15px;
        margin-bottom: 20px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .welcome-greeting {
        color: #ffffff;
        font-size: 14px;
        font-weight: 300;
        margin-bottom: 5px;
        opacity: 0.9;
    }

    .welcome-name {
        color: #ffffff;
        font-size: 20px;
        font-weight: 700;
        margin: 5px 0;
        text-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }

    .welcome-role {
        color: #b8e6b5;
        font-size: 13px;
        font-weight: 500;
        margin-top: 5px;
        padding: 4px 10px;
        background: rgba(255,255,255,0.15);
        border-radius: 12px;
        display: inline-block;
    }
  </style>
</head>
<body>
  <div class="main-container">
    <div class="content-wrapper">
      <aside class="sidebar" role="navigation" aria-label="Main navigation">
        <div class="sidebar-content">
          <img src="image\essu-logo.png" alt="Eastern Samar State University Logo" class="logo" />
          <h2 class="patient-records-title" style="font-size: 30px !important;" >Patient Records</h2>
          <div class="sidebar-line"></div>
        </div>
        <h3 class="dashboard-title" style="font-size: 27px !important;">Dashboard</h3>
        
        <nav class="sidebar-menu" role="menu">
          <div class="menu-item" role="menuitem" onclick="navigateToStudent(this)">
              <span class="menu-text" style="font-size: 15px !important;">STUDENT</span>
          </div>
          <div class="menu-item" role="menuitem" onclick="navigateToFaculty(this)">
              <span class="menu-text" style="font-size: 15px !important;">FACULTY & STAFF</span>
          </div>
          
          <!-- RBAC: Show Login Activity only for Admin -->
          <?php if (hasPermission('view_activity_logs')): ?>
          <div class="menu-item" role="menuitem" onclick="navigateToActivityLog(this)">
              <span class="menu-text" style="font-size: 15px !important;">LOGIN ACTIVITY</span>
          </div>
          <?php endif; ?>
          
          <div class="menu-item" role="menuitem" onclick="navigateToMedicalCertificate(this)">
              <span class="menu-text" style="font-size: 15px !important;">MEDICAL CERTIFICATE</span>
          </div>
          
          <!-- RBAC: Add User Management menu item (Admin only) -->
          <?php if (isAdmin()): ?>
          <div class="menu-item" role="menuitem" onclick="window.location.href='user_management.php'">
              <span class="menu-text" style="font-size: 15px !important;">USER MANAGEMENT</span>
          </div>
          <?php endif; ?>
          
          <div class="menu-item" role="menuitem" onclick="logout(this)">
              <span class="menu-text" style="font-size: 15px !important;">LOGOUT</span>
          </div>
        </nav>

        <!-- Welcome Message at Bottom -->
        <div class="welcome-container">
            <div class="welcome-greeting">Welcome back,</div>
            <div class="welcome-name"><?= htmlspecialchars($current_user_name) ?></div>
            <div class="welcome-role"><?= htmlspecialchars(ucfirst($current_user_role)) ?></div>
        </div>
      </aside>
      
      <main class="main-content">
        <section class="content-section">
          <h3 class="section-title" style="font-size: 40px !important; font-family: Jomhuria !important;">College Department</h3>

           <div class="separator"></div>
          
          <div class="colleges-grid">
            <?php
            // Define college departments data
            $colleges = array(
                array("College of Computer Studies", 4),
                array("College of Criminal Justice", 1),
                array("College of Engineering", 3),
                array("College of Education", 2),
                array("College of Science", 2),
                array("College of Fisheries and Aquatic Science", 1),
                array("College of Business Management Accountancy", 4),
                array("College of Agriculture", 5),
                array("College of Technology", 1),
                array("College of Nursing and Allied Sciences", 3),
                array("College of Law", 1),
                array("College of Hospitality Management", 2),
                array("Graduate School", 19)
            );
            
            // Loop through colleges and generate cards
            foreach ($colleges as $college) {
                $name = $college[0];
                $courses = $college[1];
                ?>
                <article class="college-card clickable-college" onclick="navigateToCollege('<?php echo urlencode($name); ?>')">
                  <div class="college-header">
                    <span class="college-name"><?php echo htmlspecialchars($name); ?></span>
                  </div>
                  <div class="course-info">
                    <span class="course-number"><?php echo $courses; ?></span>
                    <span class="course-label">Courses</span>
                  </div>
                </article>
                <?php
            }
            ?>
          </div>
        </section>
      </main>
    </div>
  </div>
  
  <script>
    // Your existing JavaScript - keep as is
    function navigateToStudent(element) {
      element.classList.add('clicked');
      setTimeout(() => {
        element.classList.remove('clicked');
      }, 600);
      
      document.querySelectorAll('.menu-item').forEach(item => {
        item.classList.remove('active');
      });
      
      element.classList.add('active');
      console.log('Student view is already active');
    }

    function navigateToFaculty(element) {
      element.classList.add('clicked');
      setTimeout(() => {
        element.classList.remove('clicked');
      }, 600);
      
      document.querySelectorAll('.menu-item').forEach(item => {
        item.classList.remove('active');
      });
      
      element.classList.add('active');
      
      setTimeout(() => {
        window.location.href = 'dashfaculty.php';
      }, 300);
    }

    function navigateToActivityLog(element) {
      element.classList.add('clicked');
      setTimeout(() => {
        element.classList.remove('clicked');
      }, 600);
      
      document.querySelectorAll('.menu-item').forEach(item => {
        item.classList.remove('active');
      });
      
      element.classList.add('active');
      
      setTimeout(() => {
        window.location.href = 'activity_log.php';
      }, 300);
    }

    function logout(element) {
      element.classList.add('clicked');
      setTimeout(() => {
        element.classList.remove('clicked');
      }, 600);
      
      setTimeout(() => {
        window.location.href = 'logout.php';
      }, 300);
    }

    function navigateToCollege(collegeName) {
      window.location.href = 'dashcourse.php?college=' + collegeName;
    }

    function navigateToMedicalCertificate(element) {
        element.classList.add('clicked');
        setTimeout(() => {
            element.classList.remove('clicked');
            window.location.href = 'medical_cert.php';
        }, 300);
    }
  </script>
</body>
</html>