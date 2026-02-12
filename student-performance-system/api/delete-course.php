<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

function fail($m,$c=400){ http_response_code($c); echo json_encode(['success'=>false,'message'=>$m]); exit; }
if ($_SERVER['REQUEST_METHOD']!=='POST') fail('Invalid method',405);

$id = (int)($_POST['id'] ?? 0);
if ($id<1) fail('Invalid course id.');

$pdo->beginTransaction();
try {
  // Try to clear enrollments that reference this course (ignore if table/column doesn't exist)
  try { $pdo->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$id]); } catch (Throwable $e) {}

  $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
  $stmt->execute([$id]);

  if ($stmt->rowCount() === 0) { $pdo->rollBack(); fail('Course not found.',404); }
  $pdo->commit();
  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  fail('Database error: '.$e->getMessage(),500);
}
