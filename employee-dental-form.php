<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMPLOYEE DENTAL FORM</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        
        body {
            margin: 0;
            padding: 20px;
            background-color: #054D00;
        }
        
        .form-container {
            max-width: 1000px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        
        .main-title {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #2c3e50;
        }
        
        .sub-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #34495e;
        }
        
        .section {
            margin-bottom: 25px;
            border: 1px solid #bdc3c7;
            padding: 20px;
            background-color: #fff;
        }
        
        .section-title {
            font-weight: bold;
            margin-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
            padding-bottom: 8px;
            color: #2c3e50;
            font-size: 16px;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 12px;
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 12px;
            flex: 1;
            min-width: 200px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-size: 14px;
            font-weight: bold;
            color: #2c3c5e;
        }
        
        input[type="text"],
        input[type="date"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #bdc3c7;
            border-radius: 4px;
            font-size: 14px;
            background-color: #f8f9fa;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        th, td {
            border: 1px solid #bdc3c7;
            padding: 10px;
            text-align: left;
        }
        
        th {
            background-color: #ecf0f1;
            font-weight: bold;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }
        
        .checkbox-group label {
            margin-bottom: 0;
            margin-left: 8px;
            font-weight: normal;
        }
        
        .button-group {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 25px;
        }
        
        .cancel-btn {
            background-color: #e74c3c;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        
        .save-btn {
            background-color: #2ecc71;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        
        .cancel-btn:hover {
            background-color: #c0392b;
        }
        
        .save-btn:hover {
            background-color: #27ae60;
        }
        
        .footer {
            text-align: right;
            font-size: 12px;
            margin-top: 20px;
            color: #7f8c8d;
            border-top: 1px solid #ecf0f1;
            padding-top: 10px;
        }
        
        /* Dentition Chart Styles */
        .dentition-chart {
            margin: 20px 0;
            border: 2px solid #34495e;
            padding: 15px;
            background-color: #f8f9fa;
        }
        
        .chart-title {
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
            font-size: 16px;
            color: #2c3e50;
        }
        
        .teeth-grid {
            display: grid;
            grid-template-columns: repeat(10, 1fr);
            gap: 2px;
            margin-bottom: 15px;
        }
        
        .tooth {
            border: 1px solid #7f8c8d;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            cursor: pointer;
            position: relative;
            background-color: white;
        }
        
        .tooth:hover {
            background-color: #e8f4f8;
        }
        
        .tooth.selected {
            background-color: #d6eaf8;
            border: 2px solid #3498db;
        }
        
        .tooth-label {
            position: absolute;
            font-size: 10px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .tooth-label.top {
            top: -18px;
        }
        
        .tooth-label.bottom {
            bottom: -18px;
        }
        
        .quadrant-label {
            text-align: center;
            font-weight: bold;
            margin: 10px 0;
            color: #2c3e50;
        }
        
        .legend {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-top: 20px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            font-size: 12px;
        }
        
        .color-box {
            width: 15px;
            height: 15px;
            margin-right: 8px;
            border: 1px solid #7f8c8d;
        }
        
        .treatment-options {
            margin-top: 20px;
            padding: 15px;
            background-color: #ecf0f1;
            border-radius: 4px;
        }
        
        .treatment-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .treatment-row {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .treatment-row label {
            margin-bottom: 0;
            margin-right: 10px;
            min-width: 150px;
            font-weight: bold;
        }
        
        .signature-area {
            margin-top: 20px;
            border-top: 1px solid #bdc3c7;
            padding-top: 15px;
        }
        
        .signature-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .signature-field {
            flex: 1;
            margin-right: 15px;
        }
        
        .signature-field:last-child {
            margin-right: 0;
        }
        
        .employee-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #ecf0f1;
            border-radius: 4px;
        }
        
        .employee-info-item {
            flex: 1;
            margin-right: 15px;
        }
        
        .employee-info-item:last-child {
            margin-right: 0;
        }
        
        .emergency-section {
            background-color: #fff9e6;
            border-left: 4px solid #f39c12;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="header">
            <div class="main-title">UNIVERSITY INFIRMARY DENTAL FORM</div>
            <div class="sub-title">EMPLOYEE PATIENT'S INFO</div>
        </div>

        <form method="POST" action="save-faculty-dental.php">
            <!-- Employee Information Section -->
            <div class="employee-info">
                <div class="employee-info-item">
                    <label for="college_department">College/Department</label>
                    <select id="college_department" name="college_department" required>
                        <option value="">Select</option>
                        <option value="CCS">College of Computer Studies</option>
                        <option value="CCJE">College of Criminal Justice</option>
                        <option value="COE">College of Engineering</option>
                        <option value="COED">College of Education</option>
                        <option value="CS">College of Science</option>
                        <option value="CFAS">College of Fisheries and Aquatic Science</option>
                        <option value="CBMA">College of Business Management Accountancy</option>
                        <option value="CAG">College of Agriculture</option>
                        <option value="COT">College of Technology</option>
                        <option value="CONAS">College of Nursing and Allied Science</option>     
                        <option value="COL">College of Law</option>
                        <option value="COHM">College of Hospitality Management</option>
                        <option value="GS">Graduate School</option>
                    </select>
                </div>
                <div class="employee-info-item">
                    <label for="employee_number">Employee No.</label>
                    <input type="text" id="employee_number" name="employee_number" required>
                </div>
            </div>

            <!-- Personal Information Section -->
            <div class="section">
                <div class="section-title">Personal Information</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="surname">Surname</label>
                        <input type="text" id="surname" name="surname" required>
                    </div>
                    <div class="form-group">
                        <label for="first_name">Firstname</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="middle_name">Middlename</label>
                        <input type="text" id="middle_name" name="middle_name">
                    </div>
                    <div class="form-group">
                        <label for="suffix">Suffix</label>
                        <select id="suffix" name="suffix">
                            <option value="">Select</option>
                            <option value="">None</option>
                            <option value="Jr.">Jr.</option>
                            <option value="Sr.">Sr.</option>
                            <option value="II">II</option>
                            <option value="III">III</option>
                            <option value="IV">IV</option>
                            <option value="V">V</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="age">Age</label>
                        <input type="number" id="age" name="age" min="0" max="120" required>
                    </div>
                    <div class="form-group">
                        <label for="sex">Sex</label>
                        <select id="sex" name="sex" required>
                            <option value="">Select</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="civil_status">Civil Status</label>
                        <select id="civil_status" name="civil_status" required>
                            <option value="">Select</option>
                            <option value="single">Single</option>
                            <option value="married">Married</option>
                            <option value="divorced">Divorced</option>
                            <option value="widowed">Widowed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="religion">Religion</label>
                        <select id="religion" name="religion">
                            <option value="">Select</option>
                            <option value="Roman Catholic">Roman Catholic</option>
                            <option value="Islam">Islam</option>
                            <option value="Iglesia ni Cristo">Iglesia ni Cristo</option>
                            <option value="Evangelical">Evangelical</option>
                            <option value="Baptist">Baptist</option>
                            <option value="Methodist">Methodist</option>
                            <option value="Seventh-day Adventist">Seventh-day Adventist</option>
                            <option value="Church of Christ">Church of Christ</option>
                            <option value="Jehovah's Witness">Jehovah's Witness</option>
                            <option value="Mormon">Mormon</option>
                            <option value="Buddhist">Buddhist</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Agnostic">Agnostic</option>
                            <option value="Atheist">Atheist</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <input type="text" id="address" name="address" placeholder="Street House No. Brgy, Municipality, Province">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" required>
                    </div>
                    <div class="form-group">
                        <label for="place_of_birth">Place of Birth</label>
                        <input type="text" id="place_of_birth" name="place_of_birth" placeholder="City/Municipality, Province">
                    </div>
                    <div class="form-group">
                        <label for="contact_no">Contact No</label>
                        <input type="text" id="contact_no" name="contact_no">
                    </div>
                </div>
            </div>
            
            <!-- Emergency Contact Section -->
            <div class="section emergency-section">
                <div class="section-title">In Case of Emergency, Person to notify:</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="emergency_name">Complete Name</label>
                        <input type="text" id="emergency_name" name="emergency_name">
                    </div>
                    <div class="form-group">
                        <label for="relationship">Relationship</label>
                        <select id="relationship" name="relationship">
                            <option value="">Select</option>
                            <option value="Parent">Parent</option>
                            <option value="Spouse">Spouse</option>
                            <option value="Sibling">Sibling</option>
                            <option value="Child">Child</option>
                            <option value="Grandparent">Grandparent</option>
                            <option value="Uncle/Aunt">Uncle/Aunt</option>
                            <option value="Cousin">Cousin</option>
                            <option value="Friend">Friend</option>
                            <option value="Guardian">Guardian</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact">Contact</label>
                        <input type="text" id="emergency_contact" name="emergency_contact">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="emergency_address">Address</label>
                    <input type="text" id="emergency_address" name="emergency_address" placeholder="Street House No. Brgy, Municipality, Province">
                </div>
            </div>
            
            <!-- Oral Health Status Section -->
            <div class="section">
                <div class="section-title">ORAL HEALTH STATUS</div>
                
                <div class="form-group">
                    <label for="oral_exam_date">Date of Oral Examination</label>
                    <input type="date" id="oral_exam_date" name="oral_exam_date" required>
                </div>
                
                <!-- Part A: Check if present -->
                <div style="margin-bottom: 20px;">
                    <div style="font-weight: bold; margin-bottom: 10px;">A. Check ( ) if present (x) absent</div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="dental_caries" name="dental_caries" value="1">
                        <label for="dental_caries">Dental Caries</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="gingivitis" name="gingivitis" value="1">
                        <label for="gingivitis">Gingivitis/Periodontal Disease</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="debris" name="debris" value="1">
                        <label for="debris">Debris</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="calculus" name="calculus" value="1">
                        <label for="calculus">Calculus</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="abnormal_growth" name="abnormal_growth" value="1">
                        <label for="abnormal_growth">Abnormal Growth</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="cleft_lip" name="cleft_lip" value="1">
                        <label for="cleft_lip">Cleft Lip/Palate</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="others" name="others" value="1">
                        <label for="others">Others (supernumerary/mesiodens, etc)</label>
                    </div>

                    <div class="form-group" style="margin-top: 10px;">
                        <label for="others_specify">Others Specify:</label>
                        <input type="text" id="others_specify" name="others_specify">
                    </div>
                </div>
                
                <!-- Part B: Indicate Number -->
                <div style="font-weight: bold; margin-bottom: 10px;">B. Indicate Number</div>
                
                <table>
                    <tr>
                        <th>Parameter</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>No. of Permanent teeth present</td>
                        <td><input type="number" name="permanent_teeth_present" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Permanent sound teeth</td>
                        <td><input type="number" name="permanent_sound_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Decayed teeth (D)</td>
                        <td><input type="number" name="decayed_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Missing teeth (M)</td>
                        <td><input type="number" name="missing_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Filled teeth (F)</td>
                        <td><input type="number" name="filled_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>Total DMF Teeth</td>
                        <td><input type="number" name="total_dmf_teeth" min="0" max="32" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Temporary teeth present</td>
                        <td><input type="number" name="temporary_teeth_present" min="0" max="20" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Temporary sound teeth</td>
                        <td><input type="number" name="temporary_sound_teeth" min="0" max="20" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of Decayed teeth (d)</td>
                        <td><input type="number" name="decayed_temporary_teeth" min="0" max="20" value="0"></td>
                    </tr>
                    <tr>
                        <td>No. of filled teeth (f)</td>
                        <td><input type="number" name="filled_temporary_teeth" min="0" max="20" value="0"></td>
                    </tr>
                    <tr>
                        <td>Total of teeth</td>
                        <td><input type="number" name="total_teeth" min="0" max="52" value="0"></td>
                    </tr>
                </table>
            </div>
            
            <!-- Dentition Status & Treatment Needs Section -->
            <div class="section">
                <div class="section-title">DENTITION STATUS & TREATMENT NEEDS</div>
                
                <div class="dentition-chart">
                    <div class="chart-title">Legend</div>
                    
                    <!-- Upper Teeth - Permanent -->
                    <div class="quadrant-label">UPPER RIGHT PERMANENT</div>
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="18">18</div>
                        <div class="tooth" data-tooth="17">17</div>
                        <div class="tooth" data-tooth="16">16</div>
                        <div class="tooth" data-tooth="15">15</div>
                        <div class="tooth" data-tooth="14">14</div>
                        <div class="tooth" data-tooth="13">13</div>
                        <div class="tooth" data-tooth="12">12</div>
                        <div class="tooth" data-tooth="11">11</div>
                        <div class="tooth" data-tooth="21">21</div>
                        <div class="tooth" data-tooth="22">22</div>
                    </div>
                    
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="23">23</div>
                        <div class="tooth" data-tooth="24">24</div>
                        <div class="tooth" data-tooth="25">25</div>
                        <div class="tooth" data-tooth="26">26</div>
                        <div class="tooth" data-tooth="27">27</div>
                        <div class="tooth" data-tooth="28">28</div>
                        <div style="grid-column: span 4;"></div>
                    </div>
                    
                    <!-- Upper Teeth - Temporary -->
                    <div class="quadrant-label">UPPER RIGHT TEMPORARY</div>
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="55">55</div>
                        <div class="tooth" data-tooth="54">54</div>
                        <div class="tooth" data-tooth="53">53</div>
                        <div class="tooth" data-tooth="52">52</div>
                        <div class="tooth" data-tooth="51">51</div>
                        <div class="tooth" data-tooth="61">61</div>
                        <div class="tooth" data-tooth="62">62</div>
                        <div class="tooth" data-tooth="63">63</div>
                        <div class="tooth" data-tooth="64">64</div>
                        <div class="tooth" data-tooth="65">65</div>
                    </div>
                    
                    <!-- Lower Teeth - Temporary -->
                    <div class="quadrant-label">LOWER LEFT TEMPORARY</div>
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="85">85</div>
                        <div class="tooth" data-tooth="84">84</div>
                        <div class="tooth" data-tooth="83">83</div>
                        <div class="tooth" data-tooth="82">82</div>
                        <div class="tooth" data-tooth="81">81</div>
                        <div class="tooth" data-tooth="71">71</div>
                        <div class="tooth" data-tooth="72">72</div>
                        <div class="tooth" data-tooth="73">73</div>
                        <div class="tooth" data-tooth="74">74</div>
                        <div class="tooth" data-tooth="75">75</div>
                    </div>
                    
                    <!-- Lower Teeth - Permanent -->
                    <div class="quadrant-label">LOWER LEFT PERMANENT</div>
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="48">48</div>
                        <div class="tooth" data-tooth="47">47</div>
                        <div class="tooth" data-tooth="46">46</div>
                        <div class="tooth" data-tooth="45">45</div>
                        <div class="tooth" data-tooth="44">44</div>
                        <div class="tooth" data-tooth="43">43</div>
                        <div class="tooth" data-tooth="42">42</div>
                        <div class="tooth" data-tooth="41">41</div>
                        <div class="tooth" data-tooth="31">31</div>
                        <div class="tooth" data-tooth="32">32</div>
                    </div>
                    
                    <div class="teeth-grid">
                        <div class="tooth" data-tooth="33">33</div>
                        <div class="tooth" data-tooth="34">34</div>
                        <div class="tooth" data-tooth="35">35</div>
                        <div class="tooth" data-tooth="36">36</div>
                        <div class="tooth" data-tooth="37">37</div>
                        <div class="tooth" data-tooth="38">38</div>
                        <div style="grid-column: span 4;"></div>
                    </div>
                    
                    <!-- Legend -->
                    <div class="legend">
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ffffff;"></div>
                            <span>Sound</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ffcccc;"></div>
                            <span>Decayed</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ccccff;"></div>
                            <span>Filled</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #cccccc;"></div>
                            <span>Missing</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ffffcc;"></div>
                            <span>Unerupted</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ccffcc;"></div>
                            <span>Jacket Crown</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ffccff;"></div>
                            <span>Pontic</span>
                        </div>
                        <div class="legend-item">
                            <div class="color-box" style="background-color: #ccffff;"></div>
                            <span>Sealant</span>
                        </div>
                    </div>
                </div>
                
                <!-- Treatment Options -->
                <div class="treatment-options">
                    <div class="treatment-grid">
                        <div>
                            <div class="treatment-row">
                                <label for="tooth_number">Tooth No.</label>
                                <input type="text" id="tooth_number" name="tooth_number" style="width: 80px;">
                            </div>
                            <div class="treatment-row">
                                <label for="status">Status</label>
                                <select id="status" name="status" style="width: 150px;">
                                    <option value="">Select</option>
                                    <option value="sound">Sound</option>
                                    <option value="decayed">Decayed</option>
                                    <option value="filled">Filled</option>
                                    <option value="missing">Missing</option>
                                    <option value="unerupted">Unerupted</option>
                                </select>
                            </div>
                            <div class="treatment-row">
                                <label for="extraction">Extraction</label>
                                <input type="checkbox" id="extraction" name="extraction" value="1">
                            </div>
                            <div class="treatment-row">
                                <label for="oral_prophy">Oral Prophy</label>
                                <input type="checkbox" id="oral_prophy" name="oral_prophy" value="1">
                            </div>
                        </div>
                        <div>
                            <div class="treatment-row">
                                <label for="permanent_filling">Permanent Filling</label>
                                <input type="checkbox" id="permanent_filling" name="permanent_filling" value="1">
                            </div>
                            <div class="treatment-row">
                                <label for="temporary_filling">Temporary Filling</label>
                                <input type="checkbox" id="temporary_filling" name="temporary_filling" value="1">
                            </div>
                            <div class="treatment-row">
                                <label for="sealant">Sealant</label>
                                <input type="checkbox" id="sealant" name="sealant" value="1">
                            </div>
                            <div class="treatment-row">
                                <label for="others_treatment">Others (specify)</label>
                                <input type="checkbox" id="others_treatment" name="others_treatment" value="1">
                            </div>
                            <div class="treatment-row">
                                <label for="others_treatment_specify">Others Specify:</label>
                                <input type="text" id="others_treatment_specify" name="others_treatment_specify">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Signature Area -->
                <div class="signature-area">
                    <div class="signature-row">
                        <div class="signature-field">
                            <label for="remarks">Remarks</label>
                            <input type="text" id="remarks" name="remarks">
                        </div>
                        <div class="signature-field">
                            <label for="signature">Signature</label>
                            <input type="text" id="signature" name="signature">
                        </div>
                        <div class="signature-field">
                            <label for="date">Date</label>
                            <input type="date" id="date" name="date" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="button-group">
                <button type="button" onclick="window.location.href='dashfaculty.php'" class="cancel-btn">Cancel</button>
                <button type="submit" class="save-btn">Save Dental Record</button>
            </div>
        </form>
        
        <div class="footer">
            ESSU-MEDS-INF-111 Version 2<br>
            Effectivity Date: March 15, 2026
        </div>
    </div>
    
    <script>
        // Add interactivity to the teeth chart
        document.addEventListener('DOMContentLoaded', function() {
            const teeth = document.querySelectorAll('.tooth');
            
            teeth.forEach(tooth => {
                tooth.addEventListener('click', function() {
                    // Update the tooth number field
                    document.getElementById('tooth_number').value = this.getAttribute('data-tooth');
                    
                    // Visual feedback
                    teeth.forEach(t => t.classList.remove('selected'));
                    this.classList.add('selected');
                });
            });
            
            // Update tooth appearance based on status
            const statusSelect = document.getElementById('status');
            statusSelect.addEventListener('change', function() {
                const selectedTooth = document.querySelector('.tooth.selected');
                const toothNumber = document.getElementById('tooth_number').value;
                
                if (selectedTooth && selectedTooth.getAttribute('data-tooth') === toothNumber) {
                    // Reset color
                    selectedTooth.style.backgroundColor = '';
                    
                    // Set color based on status
                    switch(this.value) {
                        case 'sound':
                            selectedTooth.style.backgroundColor = '#ffffff';
                            break;
                        case 'decayed':
                            selectedTooth.style.backgroundColor = '#ffcccc';
                            break;
                        case 'filled':
                            selectedTooth.style.backgroundColor = '#ccccff';
                            break;
                        case 'missing':
                            selectedTooth.style.backgroundColor = '#cccccc';
                            break;
                        case 'unerupted':
                            selectedTooth.style.backgroundColor = '#ffffcc';
                            break;
                    }
                }
            });

            // Set default date to today
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('oral_exam_date').value = today;
            document.getElementById('date').value = today;

            // Calculate total DMF teeth automatically
            function calculateTotalDMF() {
                const decayed = parseInt(document.querySelector('input[name="decayed_teeth"]').value) || 0;
                const missing = parseInt(document.querySelector('input[name="missing_teeth"]').value) || 0;
                const filled = parseInt(document.querySelector('input[name="filled_teeth"]').value) || 0;
                const totalDMF = decayed + missing + filled;
                document.querySelector('input[name="total_dmf_teeth"]').value = totalDMF;
            }

            // Calculate total teeth automatically
            function calculateTotalTeeth() {
                const permanent = parseInt(document.querySelector('input[name="permanent_teeth_present"]').value) || 0;
                const temporary = parseInt(document.querySelector('input[name="temporary_teeth_present"]').value) || 0;
                const totalTeeth = permanent + temporary;
                document.querySelector('input[name="total_teeth"]').value = totalTeeth;
            }

            // Add event listeners for automatic calculations
            document.querySelector('input[name="decayed_teeth"]').addEventListener('input', calculateTotalDMF);
            document.querySelector('input[name="missing_teeth"]').addEventListener('input', calculateTotalDMF);
            document.querySelector('input[name="filled_teeth"]').addEventListener('input', calculateTotalDMF);
            document.querySelector('input[name="permanent_teeth_present"]').addEventListener('input', calculateTotalTeeth);
            document.querySelector('input[name="temporary_teeth_present"]').addEventListener('input', calculateTotalTeeth);
        });
    </script>
</body>
</html>