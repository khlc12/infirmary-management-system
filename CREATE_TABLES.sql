-- College Table
CREATE TABLE college (
  college_id VARCHAR(10) NOT NULL,
  name VARCHAR(100) NOT NULL,
  PRIMARY KEY (college_id),
  UNIQUE KEY (name)
);

-- Course Table
CREATE TABLE course (
  course_id VARCHAR(20) NOT NULL,
  college_id VARCHAR(10) NOT NULL,
  name VARCHAR(100) NOT NULL,
  PRIMARY KEY (course_id),
  KEY (college_id),
  FOREIGN KEY (college_id) REFERENCES college(college_id) ON DELETE CASCADE
);

-- Roles Table
CREATE TABLE roles (
  id INT(11) NOT NULL AUTO_INCREMENT,
  role_name VARCHAR(50) NOT NULL,
  description TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY (role_name)
);

-- Permissions Table
CREATE TABLE permissions (
  id INT(11) NOT NULL AUTO_INCREMENT,
  permission_name VARCHAR(100) NOT NULL,
  description TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY (permission_name)
);

-- User Table
CREATE TABLE user_tab (
  id INT(11) NOT NULL AUTO_INCREMENT,
  username VARCHAR(255) NOT NULL,
  password VARCHAR(255) DEFAULT NULL,
  role_id INT(11) NOT NULL DEFAULT 2,
  full_name VARCHAR(200) DEFAULT NULL,
  email VARCHAR(255) DEFAULT NULL,
  status ENUM('active', 'inactive') DEFAULT 'active',
  created_by INT(11) DEFAULT NULL,
  last_login TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY (username),
  KEY (role_id),
  KEY (created_by),
  FOREIGN KEY (role_id) REFERENCES roles(id),
  FOREIGN KEY (created_by) REFERENCES user_tab(id) ON DELETE SET NULL
);

-- Role Permissions Junction Table
CREATE TABLE role_permissions (
  role_id INT(11) NOT NULL,
  permission_id INT(11) NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  KEY (permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Patient Table
CREATE TABLE patient (
  id INT(11) NOT NULL AUTO_INCREMENT,
  patient_id VARCHAR(10) DEFAULT NULL,
  patient_type ENUM('student', 'employee') NOT NULL,
  student_number VARCHAR(50) DEFAULT NULL,
  year_level INT(11) DEFAULT NULL,
  section VARCHAR(10) DEFAULT NULL,
  employee_number VARCHAR(50) DEFAULT NULL,
  college_department VARCHAR(255) DEFAULT NULL,
  college_id VARCHAR(10) DEFAULT NULL,
  course_id VARCHAR(20) DEFAULT NULL,
  surname VARCHAR(100) NOT NULL,
  firstname VARCHAR(100) NOT NULL,
  middlename VARCHAR(100) DEFAULT NULL,
  suffix VARCHAR(10) DEFAULT NULL,
  age INT(11) DEFAULT NULL,
  sex ENUM('Male', 'Female') DEFAULT NULL,
  civil_status VARCHAR(20) DEFAULT NULL,
  religion VARCHAR(100) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  date_of_birth DATE DEFAULT NULL,
  place_of_birth VARCHAR(200) DEFAULT NULL,
  contact_no VARCHAR(20) DEFAULT NULL,
  father_name VARCHAR(200) DEFAULT NULL,
  mother_maiden_name VARCHAR(200) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY (patient_id),
  UNIQUE KEY (student_number),
  UNIQUE KEY (employee_number),
  KEY (college_id),
  KEY (course_id),
  FOREIGN KEY (college_id) REFERENCES college(college_id),
  FOREIGN KEY (course_id) REFERENCES course(course_id)
);

-- Activity Logs Table
CREATE TABLE activity_logs (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  activity_type VARCHAR(100) NOT NULL,
  target_type VARCHAR(50) DEFAULT NULL,
  target_id VARCHAR(50) DEFAULT NULL,
  description TEXT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY (user_id),
  FOREIGN KEY (user_id) REFERENCES user_tab(id) ON DELETE CASCADE
);

-- Emergency Contacts Table
CREATE TABLE emergency_contacts (
  id INT(11) NOT NULL AUTO_INCREMENT,
  patient_id INT(11) NOT NULL,
  full_name VARCHAR(200) NOT NULL,
  relationship VARCHAR(50) DEFAULT NULL,
  contact_no VARCHAR(20) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY (patient_id),
  FOREIGN KEY (patient_id) REFERENCES patient(id) ON DELETE CASCADE
);

-- Medical Records Table
CREATE TABLE medical_records (
  id INT(11) NOT NULL AUTO_INCREMENT,
  medical_id VARCHAR(12) DEFAULT NULL,
  patient_id INT(11) NOT NULL,
  past_hypertension TINYINT(1) DEFAULT 0,
  past_diabetes TINYINT(1) DEFAULT 0,
  past_cardiovascular TINYINT(1) DEFAULT 0,
  past_cancer TINYINT(1) DEFAULT 0,
  past_thyroid TINYINT(1) DEFAULT 0,
  past_asthma TINYINT(1) DEFAULT 0,
  past_operations TINYINT(1) DEFAULT 0,
  past_allergies TINYINT(1) DEFAULT 0,
  past_others TEXT DEFAULT NULL,
  present_hypertension TINYINT(1) DEFAULT 0,
  present_diabetes TINYINT(1) DEFAULT 0,
  present_cardiovascular TINYINT(1) DEFAULT 0,
  present_cancer TINYINT(1) DEFAULT 0,
  present_thyroid TINYINT(1) DEFAULT 0,
  present_asthma TINYINT(1) DEFAULT 0,
  present_operations TINYINT(1) DEFAULT 0,
  present_allergies TINYINT(1) DEFAULT 0,
  present_others TEXT DEFAULT NULL,
  family_hypertension TINYINT(1) DEFAULT 0,
  family_diabetes TINYINT(1) DEFAULT 0,
  family_cardiovascular TINYINT(1) DEFAULT 0,
  family_cancer TINYINT(1) DEFAULT 0,
  family_thyroid TINYINT(1) DEFAULT 0,
  family_asthma TINYINT(1) DEFAULT 0,
  family_allergies TINYINT(1) DEFAULT 0,
  family_others TEXT DEFAULT NULL,
  current_medications TEXT DEFAULT NULL,
  bp VARCHAR(20) DEFAULT NULL,
  hr VARCHAR(20) DEFAULT NULL,
  rr VARCHAR(20) DEFAULT NULL,
  temperature VARCHAR(20) DEFAULT NULL,
  height VARCHAR(20) DEFAULT NULL,
  weight VARCHAR(20) DEFAULT NULL,
  bmi VARCHAR(20) DEFAULT NULL,
  remarks TEXT DEFAULT NULL,
  signature VARCHAR(200) DEFAULT NULL,
  date DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY (medical_id),
  KEY (patient_id),
  FOREIGN KEY (patient_id) REFERENCES patient(id) ON DELETE CASCADE
);

-- Dental Records Table
CREATE TABLE dental_records (
  id INT(11) NOT NULL AUTO_INCREMENT,
  dental_id VARCHAR(12) DEFAULT NULL,
  patient_id INT(11) NOT NULL,
  oral_exam_date DATE DEFAULT NULL,
  dental_caries TINYINT(1) DEFAULT 0,
  gingivitis TINYINT(1) DEFAULT 0,
  debris TINYINT(1) DEFAULT 0,
  calculus TINYINT(1) DEFAULT 0,
  abnormal_growth TINYINT(1) DEFAULT 0,
  cleft_lip TINYINT(1) DEFAULT 0,
  others_condition TINYINT(1) DEFAULT 0,
  others_specify TEXT DEFAULT NULL,
  permanent_teeth_present INT(11) DEFAULT NULL,
  permanent_sound_teeth INT(11) DEFAULT NULL,
  decayed_teeth INT(11) DEFAULT NULL,
  missing_teeth INT(11) DEFAULT NULL,
  filled_teeth INT(11) DEFAULT NULL,
  total_dmf_teeth INT(11) DEFAULT NULL,
  temporary_teeth_present INT(11) DEFAULT NULL,
  temporary_sound_teeth INT(11) DEFAULT NULL,
  decayed_temporary_teeth INT(11) DEFAULT NULL,
  filled_temporary_teeth INT(11) DEFAULT NULL,
  total_teeth INT(11) DEFAULT NULL,
  tooth_number VARCHAR(10) DEFAULT NULL,
  tooth_status ENUM('sound', 'decayed', 'filled', 'missing', 'unerupted') DEFAULT NULL,
  extraction TINYINT(1) DEFAULT 0,
  oral_prophy TINYINT(1) DEFAULT 0,
  permanent_filling TINYINT(1) DEFAULT 0,
  temporary_filling TINYINT(1) DEFAULT 0,
  sealant TINYINT(1) DEFAULT 0,
  others_treatment TINYINT(1) DEFAULT 0,
  others_treatment_specify TEXT DEFAULT NULL,
  remarks TEXT DEFAULT NULL,
  signature VARCHAR(200) DEFAULT NULL,
  date DATE DEFAULT NULL,
  attending_dentist VARCHAR(200) DEFAULT NULL,
  follow_up_date DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY (dental_id),
  KEY (patient_id),
  FOREIGN KEY (patient_id) REFERENCES patient(id) ON DELETE CASCADE
);

-- Medical Certificates Table
CREATE TABLE medical_certificates (
  id INT(11) NOT NULL AUTO_INCREMENT,
  certificate_number VARCHAR(50) DEFAULT NULL,
  patient_id INT(11) NOT NULL,
  user_id INT(11) NOT NULL,
  patient_name VARCHAR(200) NOT NULL,
  age INT(11) NOT NULL,
  sex ENUM('Male', 'Female') NOT NULL,
  address TEXT DEFAULT NULL,
  examination_date DATE NOT NULL,
  examination_findings TEXT DEFAULT NULL,
  status ENUM('Fit', 'Unfit') NOT NULL,
  remarks TEXT DEFAULT NULL,
  issued_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY (certificate_number),
  KEY (patient_id),
  KEY (user_id),
  FOREIGN KEY (patient_id) REFERENCES patient(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES user_tab(id) ON DELETE CASCADE
);

-- Dental Certificates Table
CREATE TABLE dental_certificates (
  id INT(11) NOT NULL AUTO_INCREMENT,
  certificate_number VARCHAR(50) DEFAULT NULL,
  patient_id INT(11) NOT NULL,
  user_id INT(11) NOT NULL,
  patient_name VARCHAR(200) NOT NULL,
  age INT(11) NOT NULL,
  sex ENUM('Male', 'Female') NOT NULL,
  address TEXT DEFAULT NULL,
  examination_date DATE NOT NULL,
  treatments LONGTEXT NOT NULL,
  tooth_numbers VARCHAR(255) DEFAULT NULL,
  other_treatment TEXT DEFAULT NULL,
  remarks TEXT DEFAULT NULL,
  issued_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY (certificate_number),
  KEY (patient_id),
  KEY (user_id),
  FOREIGN KEY (patient_id) REFERENCES patient(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES user_tab(id) ON DELETE CASCADE
);