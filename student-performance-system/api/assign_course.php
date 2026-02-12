<?php
require_once __DIR__ . '/../config/database.php'; // make sure $pdo is included
require_once __DIR__ . '/../includes/functions.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

$studentId = $input['student_id'] ?? null;
$courseIds = $input['course_ids'] ?? [];
$semester = $input['semester'] ?? null; // <-- get semester from JSON

if (!$studentId || empty($courseIds) || !$semester) {
    echo json_encode(['success' => false, 'message' => 'Missing data']);
    exit;
}

try {
    foreach ($courseIds as $courseId) {
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, semester) VALUES (?, ?, ?)");
        $stmt->execute([$studentId, $courseId, $semester]);
    }

    echo json_encode(['success' => true, 'message' => 'Courses assigned successfully.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
