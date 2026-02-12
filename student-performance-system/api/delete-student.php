<?php
declare(strict_types=1);
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

function fail(string $m, int $code=400){
  http_response_code($code);
  echo json_encode(['success'=>false,'message'=>$m]);
  exit;
}

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid method', 405);

  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  if ($id < 1) fail('Invalid student id.');

  $pdo->beginTransaction();

  // If you have dependent rows (e.g., enrollments), remove them first to avoid FK errors
  try {
    $pdo->prepare("DELETE FROM enrollments WHERE student_id = ?")->execute([$id]);
  } catch (Throwable $e) {
    // If table doesn't exist, ignore
  }

  $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
  $stmt->execute([$id]);
  $deleted = $stmt->rowCount();

  if ($deleted === 0) {
    $pdo->rollBack();
    fail('Student not found.', 404);
  }

  $pdo->commit();
  echo json_encode(['success'=>true, 'deleted'=>$deleted]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  fail('Database error: '.$e->getMessage(), 500);
}
