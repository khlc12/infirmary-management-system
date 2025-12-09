<?php
// RBAC: Start session at the VERY TOP of the file
session_start();
require 'auth_helper.php';

// Require login
requireLogin();
checkSessionTimeout();

// Log page access


// Get the college name from URL parameter or session
$collegeName = isset($_GET['college']) ? urldecode($_GET['college']) : 
              (isset($_SESSION['current_college']) ? $_SESSION['current_college'] : 'College of Computer Studies');

// Store in session for future use
$_SESSION['current_college'] = $collegeName;

// Define courses for each college
$collegeCourses = array(
    "College of Computer Studies" => array(
        "Information Technology",
        "Computer Science",
        "Entertainment and Multimedia Computing",
        "Associate in Computer Technology"
    ),
    "College of Criminal Justice" => array(
        "Criminology"
    ),
    "College of Engineering" => array(
        "Civil Engineering",
        "Electrical Engineering",
        "Computer Engineering",
    ),
    "College of Education" => array(
        "Elementary Education",
        "Secondary Education",
    ),
    "College of Science" => array(
        "Biology",
        "Environmental Science",
    ),
    "College of Fisheries and Aquatic Science" => array(
        "Fisheries",
    ),
    "College of Business Management Accountancy" => array(
        "Business Administration",
        "Accountancy",
        "Accounting Information System",
        "Entrepreneurship"
    ),
    "College of Agriculture" => array(
        "Agriculture",
    ),
    "College of Technology" => array(
        "Industrial Technology"
    ),
    "College of Nursing and Allied Sciences" => array(
        "Nursing",
        "Midwifery",
        "Nutrition & Dietetics"
    ),
    "College of Law" => array(
        "Juris Doctor"
    ),
    "College of Hospitality Management" => array(
        "Hospitality Management",
        "Tourism Management"
    ),
    "Graduate School" => array(
        "Doctor Of Philosophy In Animal Science",
        "Doctor Of Philosophy In Crop Science",
        "Doctor Of Philosophy In Education Major In Educational Management",
        "Master Of Arts In Education Major In Filipino Language Teaching",
        "Master In Agricultural Sciences Major In Animal Science",
        "Master In Agricultural Sciences Major In Crop Science",
        "Master Of Arts In Education In Biology",
        "Master Of Arts In Education Major In Educational Management",
        "Master Of Arts In Education Major In Elementary Education",
        "Master Of Arts In Education Major In English Language Teaching",
        "Master Of Arts In Education Major In Kindergarten Education",
        "Master Of Arts In Education Major In Science Teaching",
        "Master Of Arts In Education Major In Social Science",
        "Master Of Arts In Education Major In Teaching Mathematics",
        "Master Of Arts In Management",
        "Master Of Arts In Teaching Mathematics",
        "Master Of Arts In Teaching Vocational Education Major In Entrepreneurship",
    )
);

// Get courses for the selected college, default to Computer Studies if not found
$courses = isset($collegeCourses[$collegeName]) ? $collegeCourses[$collegeName] : $collegeCourses["College of Computer Studies"];

// Check if we need to add a new course (your existing code)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newCourseName'])) {
    $newCourse = trim($_POST['newCourseName']);
    
    // Initialize session array if it doesn't exist
    if (!isset($_SESSION['addedCourses'])) {
        $_SESSION['addedCourses'] = array();
    }
    
    // Add the new course to session
    if (!empty($newCourse) && !in_array($newCourse, $_SESSION['addedCourses'])) {
        $_SESSION['addedCourses'][] = $newCourse;
    }
}

// Get any added courses from session
$addedCourses = isset($_SESSION['addedCourses']) ? $_SESSION['addedCourses'] : array();

// Combine existing courses with added courses
$allCourses = array_merge($courses, $addedCourses);
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="dashcors.css">

  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="website" />
  <meta property="og:title" content="Patient Records Dashboard | <?php echo htmlspecialchars($collegeName); ?> | Eastern Samar State University" />
  <meta property="og:description" content="Eastern Samar State University Patient Records Dashboard for <?php echo htmlspecialchars($collegeName); ?> programs." />
  
  
  
<script type="module" src="https://static.rocket.new/rocket-web.js?_cfg=https%3A%2F%2Ffrancinem5958back.builtwithrocket.new&_be=https%3A%2F%2Fapplication.rocket.new&_v=0.1.8"></script>
</head>
<body class="dashcourse-full-width">
  <div class="main-container">
    
    <main class="main-content">
        <!-- Updated Back Button with navigation to dashboard.php -->
        <button class="bottom-btn" style="font-size: 20px" onclick="goBackToDashboard()">←</button>

      <div class="separator"></div>
      
      <section class="content-section">
        <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
          <h2 class="college-title" style="font-size: 40px; font-family: Jomhuria"><?php echo htmlspecialchars($collegeName); ?></h2>
        </div>
        
        <div class="programs-container">
          <?php foreach ($allCourses as $course): ?>
          <article class="program-card">
            <div class="program-header">
              <h3 class="program-title"><?php echo htmlspecialchars($course); ?></h3>
            </div>
            <button class="view-details-btn" onclick="viewCourseDetails('<?php echo urlencode($course); ?>', '<?php echo urlencode($collegeName); ?>')">View Details</button>
          </article>
          <?php endforeach; ?>
        </div>
        
        <div class="bottom-buttons">
          <button class="bottom-btn">Medical</button>
          <button class="bottom-btn">Dental</button>
        </div>
      </section>
    </main>
  </div>
  
  
  <script>
    // Function to navigate to student dashboard
    function navigateToStudent() {
      window.location.href = 'dashstudent.php';
    }
    
    // Function to navigate to faculty dashboard
    function navigateToFaculty() {
      window.location.href = 'dashfaculty.php';
    }
    
    // Function to navigate back to dashboard.php
    function goBackToDashboard() {
      window.location.href = 'index.php';
    }
    
    // Function to navigate to patientlist.php with course parameter
    function viewCourseDetails(course, college) {
      window.location.href = 'patientlist.php?course=' + course + '&college=' + college;
    }
    
    // Function to navigate to student medical form
    function navigateToMedicalForm() {
        // Get the college name from the current page
        const collegeName = '<?php echo urlencode($collegeName); ?>';
        if (collegeName) {
            window.location.href = 'student-medical-form.php?college=' + collegeName;
        } else {
            alert('College information not found. Please go back and try again.');
        }
    }
    
    // Add event listener to Medical button
  document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.bottom-btn').forEach(btn => {
          if (btn.textContent.trim() === 'Medical') {
              btn.addEventListener('click', navigateToMedicalForm);
          }
      });
  });

    // Function to navigate to student dental form
    function navigateToDentalForm() {
        // Get the college name from the current page
        const collegeName = '<?php echo urlencode($collegeName); ?>';
        if (collegeName) {
            window.location.href = 'student-dental-form.php?college=' + collegeName;
        } else {
            alert('College information not found. Please go back and try again.');
        }
    }

  // Add event listener to Dental button
  document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.bottom-btn').forEach(btn => {
          if (btn.textContent.trim() === 'Dental') {
              btn.addEventListener('click', navigateToDentalForm);
          }
      });
  });
    
    // Add click handlers for interactive elements
    document.querySelectorAll('.view-details-btn').forEach(btn => {
      btn.addEventListener('click', function() {
        console.log('View details clicked for:', this.closest('.program-card').querySelector('.program-title').textContent);
      });
    });
    
    document.querySelectorAll('.bottom-btn').forEach(btn => {
      // Skip the back button to prevent double functionality
      if (!btn.hasAttribute('onclick') && btn.textContent === 'Medical') {
        btn.addEventListener('click', navigateToMedicalForm);
      }
    });
  </script>
</body>
</html>