<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

function fail($m,$c=400){ http_response_code($c); echo json_encode(['success'=>false,'message'=>$m]); exit; }
if ($_SERVER['REQUEST_METHOD']!=='POST') fail('Invalid method',405);

$course_code = trim($_POST['course_code'] ?? '');
$name        = trim($_POST['name'] ?? '');
$credits     = (int)($_POST['credits'] ?? 0);
$program     = trim($_POST['program'] ?? '');
$semester    = trim($_POST['semester'] ?? '');
$description = trim($_POST['description'] ?? '');
$status      = trim($_POST['status'] ?? 'active');

if ($course_code==='' || $name==='' || $credits<1 || $program==='' || $semester==='' || $status==='') {
  fail('Course Code, Name, Credits, Program, Semester, Status are required.');
}

$ok = $pdo->prepare(
  "INSERT INTO courses (course_code,name,credits,program,semester,description,status)
   VALUES (?,?,?,?,?,?,?)"
)->execute([$course_code,$name,$credits,$program,$semester,($description?:null),$status]);

if (!$ok) fail('Insert failed.');

echo json_encode(['success'=>true,'id'=>(int)$pdo->lastInsertId()]);
