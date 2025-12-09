<?php
// RBAC: Add at the very top
session_start();
require 'auth_helper.php';

// Require login
requireLogin();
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
    .colleges-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 25px;
      margin-top: 30px;
    }
    
    .college-card {
      background: white;
      border-radius: 12px;
      padding: 25px;
      box-shadow: 0 3px 10px rgba(0,0,0,0.1);
      border: 1px solid #e0e0e0;
      text-align: center;
    }
    
    .college-name {
      font-size: 24px;
      font-weight: 600;
      color: #054d00;
      margin-bottom: 15px;
    }
    
    .course-info {
      color: #666;
      margin-bottom: 20px;
      font-size: 14px;
    }
    
    .action-buttons {
      display: flex;
      gap: 12px;
      justify-content: center;
    }
    
    .action-btn {
      padding: 12px 20px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 500;
      flex: 1;
      max-width: 140px;
    }
    
    .btn-add {
      background: #054d00;
      color: white;
    }
    
    .btn-view {
      background: #f8f9fa;
      color: #054d00;
      border: 1px solid #054d00;
    }
    
    .action-btn:hover {
      opacity: 0.9;
    }
    
    .btn-add:hover {
      background: #043800;
    }
    
    .btn-view:hover {
      background: #e8f5e9;
    }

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
          <div class="menu-item active" role="menuitem" onclick="navigateToFaculty(this)">
              <span class="menu-text" style="font-size: 15px !important;">FACULTY & STAFF</span>
          </div>
          <div class="menu-item" role="menuitem" onclick="navigateToActivityLog(this)">
              <span class="menu-text" style="font-size: 15px !important;">LOGIN ACTIVITY</span>
          </div>
          <div class="menu-item" role="menuitem" onclick="navigateToMedicalCertificate(this)">
              <span class="menu-text" style="font-size: 15px !important;">MEDICAL CERTIFICATE</span>
          </div>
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
          <h3 class="section-title" style="font-size: 40px !important; font-family: Jomhuria !important;">Faculty and Staff</h3>

           <div class="separator"></div>
          
          <div class="colleges-grid">
            <!-- Faculty Card -->
            <article class="college-card">
              <div class="college-name" style="font-size: 24px; font-weight: 600; color: #054d00; margin-bottom: 15px;">Faculty & Staff</div>
              <div class="course-info" style="color: #666; margin-bottom: 20px; font-size: 14px;">Teaching Staff Members</div>
              <div class="action-buttons">
                <button class="action-btn btn-add" onclick="addNewRecord('Faculty')">
                  Add New Record
                </button>
                <button class="action-btn btn-view" onclick="viewPatientList('Faculty')">
                  View Patient List
                </button>
              </div>
            </article>
          </div>
        </section>
      </main>
    </div>
  </div>
  
  <script>
    // Function to add new record
    function addNewRecord(employeeType) {
      // Show modal to select record type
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
        <div style="background: white; padding: 30px; border-radius: 10px; text-align: center; min-width: 300px;">
          <h3 style="margin-bottom: 20px; color: #054d00;">Select Record Type</h3>
          <p style="margin-bottom: 20px;">Add new record for: <strong>${decodeURIComponent(employeeType)}</strong></p>
          <div style="display: flex; gap: 15px; justify-content: center;">
            <button onclick="selectRecordType('medical', '${employeeType}')" style="padding: 10px 20px; background-color: #054d00; color: white; border: none; border-radius: 5px; cursor: pointer;">
              Medical Record
            </button>
            <button onclick="selectRecordType('dental', '${employeeType}')" style="padding: 10px 20px; background-color: #054d00; color: white; border: none; border-radius: 5px; cursor: pointer;">
              Dental Record
            </button>
          </div>
          <br>
          <button onclick="closeModal()" style="padding: 8px 16px; background-color: #e74c3c; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Cancel
          </button>
        </div>
      `;
      
      document.body.appendChild(modal);
    }
    
    // Function to select record type and navigate
    function selectRecordType(type, employeeType) {
      if (type === 'medical') {
        window.location.href = 'employee-medical-form.php?type=' + employeeType;
      } else if (type === 'dental') {
        window.location.href = 'employee-dental-form.php?type=' + employeeType;
      }
    }
    
    // Function to close modal
    function closeModal() {
      const modal = document.querySelector('div[style*="position: fixed"]');
      if (modal) modal.remove();
    }
    
    // Function to view patient list
    function viewPatientList(employeeType) {
      window.location.href = 'employee-patientlist.php?type=' + employeeType.toLowerCase();
    }
    
    // Function to navigate to student dashboard with animation
    function navigateToStudent(element) {
      element.classList.add('clicked');
      setTimeout(() => {
        element.classList.remove('clicked');
      }, 600);
      
      document.querySelectorAll('.menu-item').forEach(item => {
        item.classList.remove('active');
      });
      
      element.classList.add('active');
      
      setTimeout(() => {
        window.location.href = 'index.php';
      }, 300);
    }
    
    // Function to navigate to faculty dashboard with animation
    function navigateToFaculty(element) {
      element.classList.add('clicked');
      setTimeout(() => {
        element.classList.remove('clicked');
      }, 600);
      
      document.querySelectorAll('.menu-item').forEach(item => {
        item.classList.remove('active');
      });
      
      element.classList.add('active');
      
      console.log('Faculty view is already active');
    }

    // Function to navigate to activity log with animation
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

    // Function to logout
    function logout(element) {
      element.classList.add('clicked');
      setTimeout(() => {
        element.classList.remove('clicked');
      }, 600);
      
      setTimeout(() => {
        window.location.href = 'logout.php';
      }, 300);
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