<?php
// get_courses.php - Helper file to load courses by college
header('Content-Type: application/json');
require 'db.php';

$college_id = $_GET['college_id'] ?? '';

if (empty($college_id)) {
    echo json_encode([]);
    exit;
}

try {
    $sql = "SELECT course_id, name FROM course WHERE college_id = :college_id ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':college_id', $college_id);
    $stmt->execute();
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($courses);
} catch (PDOException $e) {
    error_log("Error loading courses: " . $e->getMessage());
    echo json_encode([]);
}
?>