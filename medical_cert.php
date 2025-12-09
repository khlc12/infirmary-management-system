<?php
session_start();
require 'auth_helper.php';
require 'db.php';

// RBAC: Require login and permission to issue certificates
requireLogin();
requirePermission('issue_certificates');
checkSessionTimeout();

// Get current user info for welcome message
$current_user_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
$current_user_role = $_SESSION['role_name'] ?? 'Staff';

// Log page access
logUserActivity('page_access', 'Accessed Medical/Dental Certificates');

// Log page access
logActivity($_SESSION['user_id'], 'page_access', 'Accessed Medical/Dental Certificates');

$message = '';
$message_type = '';
$certificate_type = $_GET['type'] ?? 'medical';

// Get all patients from unified patient table (both students and employees)
try {
    $patients_stmt = $pdo->query("SELECT 
        p.id,
        p.patient_id, 
        p.student_number,
        p.employee_number,
        p.patient_type,
        p.surname, 
        p.firstname, 
        p.middlename, 
        p.age, 
        p.sex, 
        p.address
    FROM patient p 
    ORDER BY p.surname, p.firstname");
    $patients = $patients_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = 'Error loading patients: ' . $e->getMessage();
    $message_type = 'error';
    $patients = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical & Dental Certificates - ESSU Infirmary</title>
    <link rel="stylesheet" href="dashbor.css">
    <style>
        .certificate-container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .certificate-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #054d00;
        }

        .certificate-title {
            font-family: Jomhuria, serif;
            font-size: 48px;
            color: #054d00;
            margin: 0;
        }

        .certificate-type-tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid #dee2e6;
        }

        .certificate-tab {
            padding: 12px 25px;
            background: #f8f9fa;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-weight: 600;
            color: #6c757d;
            transition: all 0.3s ease;
        }

        .certificate-tab.active {
            color: #054d00;
            border-bottom-color: #054d00;
            background: white;
        }

        .certificate-tab:hover {
            background: #e9ecef;
        }

        .form-container {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            border: 1px solid #dee2e6;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #054d00;
        }

        .form-group select,
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-group textarea {
            height: 80px;
            resize: vertical;
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .treatment-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .treatment-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .treatment-option input[type="checkbox"] {
            width: auto;
        }

        .treatment-option label {
            margin: 0;
            font-weight: normal;
            color: #495057;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-preview {
            background: #054d00;
            color: white;
        }

        .btn-preview:hover {
            background: #0b6305;
        }

        .btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .message {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-section {
            display: none;
        }

        .form-section.active {
            display: block;
        }

        .preview-section {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            display: none;
        }

        .preview-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-print {
            background: #28a745;
            color: white;
        }

        .btn-print:hover {
            background: #218838;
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

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .certificate-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .certificate-type-tabs {
                flex-direction: column;
            }
            
            .certificate-tab {
                text-align: center;
            }
            
            .preview-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="content-wrapper">
            <aside class="sidebar" role="navigation" aria-label="Main navigation">
                <div class="sidebar-content">
                    <img src="image/essu-logo.png" alt="Eastern Samar State University Logo" class="logo" />
                    <h2 class="patient-records-title" style="font-size: 30px !important;">Patient Records</h2>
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
                    
                    <div class="menu-item active" role="menuitem">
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
                <div class="certificate-container">
                    <div class="certificate-header">
                        <h1 class="certificate-title">Medical & Dental Certificates</h1>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="message <?= $message_type ?>">
                            <?= $message ?>
                        </div>
                    <?php endif; ?>

                    <!-- Certificate Type Tabs -->
                    <div class="certificate-type-tabs">
                        <button type="button" class="certificate-tab <?= $certificate_type == 'medical' ? 'active' : '' ?>" 
                                onclick="switchCertificateType('medical')">
                            Medical Certificate
                        </button>
                        <button type="button" class="certificate-tab <?= $certificate_type == 'dental' ? 'active' : '' ?>" 
                                onclick="switchCertificateType('dental')">
                            Dental Certificate
                        </button>
                    </div>

                    <!-- Certificate Form -->
                    <div class="form-container">
                        <h3 style="color: #054d00; margin-bottom: 20px;" id="form-title">
                            Create <?= $certificate_type == 'medical' ? 'Medical' : 'Dental' ?> Certificate
                        </h3>
                        
                        <div class="form-group">
                            <label for="patient_id">Select Patient *</label>
                            <select name="patient_id" id="patient_id" required onchange="updatePatientInfo()">
                                <option value="">-- Select Patient --</option>
                                <?php foreach ($patients as $patient): ?>
                                    <?php
                                        // Build patient full name
                                        $fullName = $patient['surname'] . ', ' . $patient['firstname'];
                                        if (!empty($patient['middlename'])) {
                                            $fullName .= ' ' . $patient['middlename'];
                                        }
                                        
                                        // Build display text with patient type
                                        $patientType = ($patient['patient_type'] === 'student') 
                                            ? 'Student: ' . ($patient['student_number'] ?? 'N/A')
                                            : 'EMP: ' . ($patient['employee_number'] ?? 'N/A');
                                        
                                        $displayText = $fullName . ' - ' . $patient['age'] . ' years, ' . ucfirst($patient['sex']) . ' (' . $patientType . ')';
                                        
                                        // Get sex abbreviation
                                        $sexAbbrev = (strtolower($patient['sex']) === 'male') ? 'M' : 'F';
                                        
                                        // Get address with fallback
                                        $address = !empty($patient['address']) ? $patient['address'] : 'Not specified';
                                    ?>
                                    <option value="<?= htmlspecialchars($patient['id']) ?>" 
                                            data-name="<?= htmlspecialchars($fullName) ?>"
                                            data-age="<?= htmlspecialchars($patient['age']) ?>"
                                            data-sex="<?= htmlspecialchars($sexAbbrev) ?>"
                                            data-address="<?= htmlspecialchars($address) ?>">
                                        <?= htmlspecialchars($displayText) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Patient Information Display -->
                        <div id="patient-info" style="display: none; background: #e9f7ef; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #054d00;">
                            <h4 style="color: #054d00; margin-top: 0;">Selected Patient Information:</h4>
                            <div class="form-row">
                                <div class="form-group">
                                    <strong>Name:</strong> <span id="display-patient-name">-</span>
                                </div>
                                <div class="form-group">
                                    <strong>Age:</strong> <span id="display-patient-age">-</span>
                                </div>
                                <div class="form-group">
                                    <strong>Sex:</strong> <span id="display-patient-sex">-</span>
                                </div>
                            </div>
                            <div class="form-group">
                                <strong>Address:</strong> <span id="display-patient-address">-</span>
                            </div>
                        </div>
                        
                        <!-- Medical Certificate Form -->
                        <div id="medical-form" class="form-section <?= $certificate_type == 'medical' ? 'active' : '' ?>">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="examination_date">Examination Date *</label>
                                    <input type="date" name="examination_date" id="examination_date" required 
                                           value="<?= date('Y-m-d') ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="status">Status *</label>
                                    <select name="status" id="status" required>
                                        <option value="">-- Select Status --</option>
                                        <option value="Fit">Fit</option>
                                        <option value="Unfit">Unfit</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="remarks">Remarks</label>
                                <textarea name="remarks" id="remarks" placeholder="Additional remarks or findings..."></textarea>
                            </div>
                        </div>
                        
                        <!-- Dental Certificate Form -->
                        <div id="dental-form" class="form-section <?= $certificate_type == 'dental' ? 'active' : '' ?>">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="dental_examination_date">Examination Date *</label>
                                    <input type="date" name="dental_examination_date" id="dental_examination_date" required 
                                        value="<?= date('Y-m-d') ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Treatments Done *</label>
                                <div class="treatment-options">
                                    <div class="treatment-option">
                                        <input type="checkbox" name="treatments[]" value="Oral Prophylaxis" id="oral_prophylaxis">
                                        <label for="oral_prophylaxis">Oral Prophylaxis</label>
                                    </div>
                                    <div class="treatment-option">
                                        <input type="checkbox" name="treatments[]" value="Restoration/s (Light cured)" id="restoration">
                                        <label for="restoration">Restoration/s (Light cured)</label>
                                    </div>
                                    <div class="treatment-option">
                                        <input type="checkbox" name="treatments[]" value="Extraction/s" id="extraction">
                                        <label for="extraction">Extraction/s</label>
                                    </div>
                                    <div class="treatment-option">
                                        <input type="checkbox" name="treatments[]" value="Construction of Denture (Complete/Partial)" id="denture">
                                        <label for="denture">Construction of Denture (Complete/Partial)</label>
                                    </div>
                                    <div class="treatment-option">
                                        <input type="checkbox" name="treatments[]" value="Fixed Bridge/Jacket Crown Installation" id="bridge">
                                        <label for="bridge">Fixed Bridge/Jacket Crown Installation</label>
                                    </div>
                                    <div class="treatment-option">
                                        <input type="checkbox" name="treatments[]" value="Others" id="others">
                                        <label for="others">Others</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="tooth_numbers">Tooth Numbers (if applicable)</label>
                                <input type="text" name="tooth_numbers" id="tooth_numbers" 
                                    placeholder="e.g., 16, 25, 31">
                            </div>
                            
                            <div class="form-group">
                                <label for="other_treatment">Other Treatment Details</label>
                                <input type="text" name="other_treatment" id="other_treatment" 
                                    placeholder="Specify other treatments...">
                            </div>
                            
                            <div class="form-group">
                                <label for="dental_remarks">Remarks</label>
                                <textarea name="dental_remarks" id="dental_remarks" placeholder="Additional dental remarks..."></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="btn btn-preview" onclick="showPreview()">Preview Certificate</button>
                        </div>
                    </div>

                    <!-- Preview Section -->
                    <div class="preview-section" id="preview-section">
                        <h3 style="color: #054d00; margin-bottom: 15px;">Certificate Preview</h3>
                        <div id="preview-content">
                            <!-- Preview content will be loaded here -->
                        </div>
                        <div class="preview-actions">
                            <button type="button" class="btn btn-print" onclick="printCertificate()">Print Certificate</button>
                            <button type="button" class="btn" onclick="closePreview()">Close Preview</button>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function navigateToStudent(element) {
            element.classList.add('clicked');
            setTimeout(() => {
                element.classList.remove('clicked');
                window.location.href = 'index.php';
            }, 300);
        }

        function navigateToFaculty(element) {
            element.classList.add('clicked');
            setTimeout(() => {
                element.classList.remove('clicked');
                window.location.href = 'dashfaculty.php';
            }, 300);
        }

        function navigateToActivityLog(element) {
            element.classList.add('clicked');
            setTimeout(() => {
                element.classList.remove('clicked');
                window.location.href = 'activity_log.php';
            }, 300);
        }

        function logout(element) {
            element.classList.add('clicked');
            setTimeout(() => {
                element.classList.remove('clicked');
                window.location.href = 'logout.php';
            }, 300);
        }

        function switchCertificateType(type) {
            document.querySelectorAll('.certificate-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            document.getElementById('medical-form').classList.remove('active');
            document.getElementById('dental-form').classList.remove('active');
            document.getElementById(type + '-form').classList.add('active');
            
            document.getElementById('form-title').textContent = 'Create ' + 
                (type === 'medical' ? 'Medical' : 'Dental') + ' Certificate';
            
            const url = new URL(window.location);
            url.searchParams.set('type', type);
            window.history.replaceState({}, '', url);
        }

        function updatePatientInfo() {
            const patientSelect = document.getElementById('patient_id');
            const patientInfoDiv = document.getElementById('patient-info');
            
            if (patientSelect.value) {
                const selectedOption = patientSelect.options[patientSelect.selectedIndex];
                document.getElementById('display-patient-name').textContent = selectedOption.getAttribute('data-name');
                document.getElementById('display-patient-age').textContent = selectedOption.getAttribute('data-age');
                document.getElementById('display-patient-sex').textContent = selectedOption.getAttribute('data-sex');
                document.getElementById('display-patient-address').textContent = selectedOption.getAttribute('data-address');
                patientInfoDiv.style.display = 'block';
            } else {
                patientInfoDiv.style.display = 'none';
            }
        }

        async function showPreview() {
            const patientSelect = document.getElementById('patient_id');
            const certificateType = document.querySelector('.certificate-tab.active').textContent.includes('Medical') ? 'medical' : 'dental';
            
            if (!patientSelect.value) {
                alert('Please select a patient first.');
                return;
            }

            let examDate, status, remarks;
            let treatments = [];
            let toothNumbers = '';
            let otherTreatment = '';
            let requestData = {
                type: certificateType,
                patient_id: patientSelect.value
            };

            if (certificateType === 'medical') {
                examDate = document.getElementById('examination_date').value;
                status = document.getElementById('status').value;
                remarks = document.getElementById('remarks').value;

                if (!examDate) {
                    alert('Please select examination date.');
                    return;
                }
                if (!status) {
                    alert('Please select status.');
                    return;
                }

                requestData.examination_date = examDate;
                requestData.status = status;
                requestData.remarks = remarks;
            } else {
                examDate = document.getElementById('dental_examination_date').value;
                remarks = document.getElementById('dental_remarks').value;
                toothNumbers = document.getElementById('tooth_numbers').value;
                otherTreatment = document.getElementById('other_treatment').value;

                const treatmentCheckboxes = document.querySelectorAll('input[name="treatments[]"]:checked');
                treatmentCheckboxes.forEach(checkbox => {
                    treatments.push(checkbox.value);
                });

                if (!examDate) {
                    alert('Please select examination date.');
                    return;
                }
                if (treatments.length === 0) {
                    alert('Please select at least one treatment.');
                    return;
                }

                requestData.examination_date = examDate;
                requestData.treatments = treatments;
                requestData.tooth_numbers = toothNumbers;
                requestData.other_treatment = otherTreatment;
                requestData.remarks = remarks;
            }

            // Show loading
            const previewBtn = event.target;
            const originalText = previewBtn.textContent;
            previewBtn.textContent = 'Saving...';
            previewBtn.disabled = true;

            try {
                // Save certificate to database
                const response = await fetch('save_certificate.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(requestData)
                });

                const result = await response.json();

                if (result.success) {
                    // Show preview with the saved certificate ID
                    const previewUrl = `cert_preview.php?type=${certificateType}&id=${result.certificate_id}`;
                    
                    document.getElementById('preview-content').innerHTML = `
                        <div style="background: #d4edda; padding: 10px; border-radius: 5px; margin-bottom: 15px; color: #155724; border: 1px solid #c3e6cb;">
                            <strong>✓ Success!</strong> Certificate ${result.certificate_number} has been created.
                        </div>
                        <iframe src="${previewUrl}" width="100%" height="600" style="border: 1px solid #ccc; border-radius: 5px;"></iframe>
                    `;
                    
                    document.getElementById('preview-section').style.display = 'block';

                    // Reset form after successful save
                    setTimeout(() => {
                        resetForm();
                    }, 1000);
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error saving certificate: ' + error.message);
            } finally {
                previewBtn.textContent = originalText;
                previewBtn.disabled = false;
            }
        }

        function resetForm() {
            document.getElementById('patient_id').value = '';
            document.getElementById('patient-info').style.display = 'none';
            
            // Reset medical form
            document.getElementById('examination_date').value = new Date().toISOString().split('T')[0];
            document.getElementById('status').value = '';
            document.getElementById('remarks').value = '';
            
            // Reset dental form
            document.getElementById('dental_examination_date').value = new Date().toISOString().split('T')[0];
            document.querySelectorAll('input[name="treatments[]"]').forEach(cb => cb.checked = false);
            document.getElementById('tooth_numbers').value = '';
            document.getElementById('other_treatment').value = '';
            document.getElementById('dental_remarks').value = '';
        }

        function printCertificate() {
            const iframe = document.querySelector('#preview-content iframe');
            if (iframe) {
                iframe.contentWindow.print();
            }
        }

        function closePreview() {
            document.getElementById('preview-section').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const othersCheckbox = document.getElementById('others');
            const otherTreatmentInput = document.getElementById('other_treatment');
            
            if (othersCheckbox && otherTreatmentInput) {
                othersCheckbox.addEventListener('change', function() {
                    if (this.checked) {
                        otherTreatmentInput.required = true;
                    } else {
                        otherTreatmentInput.required = false;
                    }
                });
            }
        });
    </script>
</body>
</html>