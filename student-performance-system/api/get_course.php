<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1) { echo json_encode(null); exit; }

$sql = "SELECT id, course_code, name, credits, program, semester, description, status
        FROM courses WHERE id = ? LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$row = $stmt->fetch();

echo json_encode($row ?: null);
