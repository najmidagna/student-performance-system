<?php
require_once __DIR__ . '/../config/database.php';

$studentId = $_GET['student_id'] ?? null;
if (!$studentId) {
    echo json_encode(['success' => false, 'courses' => []]);
    exit;
}

// Get courses not yet taken
$stmt = $pdo->prepare("
    SELECT id, course_code, name
    FROM courses
    WHERE id NOT IN (
        SELECT course_id FROM enrollments WHERE student_id = ?
    )
");
$stmt->execute([$studentId]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'courses' => $courses]);
