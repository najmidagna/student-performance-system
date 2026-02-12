<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    if ($id > 0) {
        // single student
        $sql = "
          SELECT s.*, 
                 (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id) AS total_enrollments
          FROM students s
          WHERE s.id = ?
          LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row) {
            echo json_encode([
                "success" => true,
                "student" => [
                    'id'                 => (int)$row['id'],
                    'student_id'         => $row['student_id'],
                    'name'               => $row['name'],
                    'email'              => $row['email'],
                    'program'            => $row['program'],
                    'status'             => $row['status'],
                    'intake'             => $row['intake'],
                    'cgpa'               => is_null($row['cgpa']) ? null : (float)$row['cgpa'],
                    'completed_credits'  => is_null($row['completed_credits']) ? 0 : (int)$row['completed_credits'],
                    'total_credits'      => is_null($row['total_credits']) ? 0 : (int)$row['total_credits'],
                    'location_lat'       => $row['location_lat'],
                    'location_lng'       => $row['location_lng'],
                    'total_enrollments'  => (int)$row['total_enrollments'],
                ]
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Student not found"]);
        }
        exit;
    }

    // all students
    $sql = "
      SELECT s.*,
             (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id) AS total_enrollments
      FROM students s
      ORDER BY s.name, s.student_id
    ";
    $rows = $pdo->query($sql)->fetchAll();

    $students = array_map(function($r) {
        return [
            'id'                 => (int)$r['id'],
            'student_id'         => $r['student_id'],
            'name'               => $r['name'],
            'email'              => $r['email'],
            'program'            => $r['program'],
            'status'             => $r['status'],
            'intake'             => $r['intake'],
            'cgpa'               => is_null($r['cgpa']) ? null : (float)$r['cgpa'],
            'completed_credits'  => is_null($r['completed_credits']) ? 0 : (int)$r['completed_credits'],
            'total_credits'      => is_null($r['total_credits']) ? 0 : (int)$r['total_credits'],
            'location_lat'       => $r['location_lat'],
            'location_lng'       => $r['location_lng'],
            'total_enrollments'  => (int)$r['total_enrollments'],
        ];
    }, $rows);

    echo json_encode(["success" => true, "students" => $students]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
