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

  // Collect inputs
  $id                = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  $student_id        = trim($_POST['student_id'] ?? '');
  $name              = trim($_POST['name'] ?? '');
  $email             = trim($_POST['email'] ?? '');
  $program           = trim($_POST['program'] ?? '');
  $status            = trim($_POST['status'] ?? 'active');
  $intake            = trim($_POST['intake'] ?? '');
  $cgpa              = $_POST['cgpa'] ?? null;
  $completed_credits = $_POST['completed_credits'] ?? 0;
  $total_credits     = $_POST['total_credits'] ?? 120;

  if ($id < 1) fail('Missing or invalid student ID.');
  if ($student_id === '' || $name === '' || $program === '' || $status === '') {
    fail('Student ID, Name, Program, Status are required.');
  }
  if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Invalid email.');

  $cgpa = ($cgpa === '' || $cgpa === null) ? null : (float)$cgpa;
  if ($cgpa !== null && ($cgpa < 0 || $cgpa > 4)) fail('CGPA must be 0–4.');

  $completed_credits = (int)$completed_credits;
  $total_credits     = (int)$total_credits;
  if ($completed_credits < 0) fail('Completed credits cannot be negative.');
  if ($total_credits < 1) fail('Total credits must be at least 1.');
  if ($completed_credits > $total_credits) fail('Completed credits cannot exceed total credits.');

  $allowed = ['active','probation','suspended','at risk','dean list','graduated'];
  if (!in_array(strtolower($status), $allowed, true)) fail('Invalid status.');

  // Update
  $sql = "UPDATE students
          SET student_id = ?, name = ?, email = ?, program = ?, intake = ?, cgpa = ?,
              completed_credits = ?, total_credits = ?, status = ?
          WHERE id = ?";
  $ok = $pdo->prepare($sql)->execute([
    $student_id,
    $name,
    ($email ?: null),
    $program,
    ($intake ?: null),
    $cgpa,
    $completed_credits,
    $total_credits,
    $status,
    $id
  ]);

  if (!$ok) fail('Update failed.');
  echo json_encode(['success'=>true]);
} catch (PDOException $e) {
  // Duplicate student_id conflict, etc.
  if ((int)$e->getCode() === 23000) fail('Student ID already exists.', 409);
  fail('Database error: '.$e->getMessage(), 500);
} catch (Throwable $e) {
  fail('Server error: '.$e->getMessage(), 500);
}
