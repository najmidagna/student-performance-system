<?php

function getDashboardMetrics($pdo) {
    $metrics = [];
    
    try {
        // Total students
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM students");
        $metrics['totalStudents'] = $stmt->fetch()['total'];
        
        // Average CGPA
        $stmt = $pdo->query("SELECT AVG(cgpa) as avg_cgpa FROM students WHERE cgpa IS NOT NULL");
        $metrics['averageCGPA'] = number_format($stmt->fetch()['avg_cgpa'] ?? 0, 2);
        
        // At-risk students (CGPA < 2.0 for probation or consecutive low performance)
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM students WHERE cgpa <= 2.0 OR status = 'probation'");
        $metrics['atRiskStudents'] = $stmt->fetch()['count'];
        
        // Dean's list students (CGPA >= 3.75 AND minimum 12 credits)
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM students WHERE cgpa >= 3.75 AND completed_credits >= 12");
        $metrics['deansListStudents'] = $stmt->fetch()['count'];
        
        // Active courses
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM courses WHERE status = 'active'");
        $metrics['activeCourses'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        // Default values if database queries fail
        $metrics['totalStudents'] = 0;
        $metrics['averageCGPA'] = '0.00';
        $metrics['atRiskStudents'] = 0;
        $metrics['deansListStudents'] = 0;
        $metrics['activeCourses'] = 0;
    }
    
    return $metrics;
}

function getRecentNotifications(PDO $pdo, $limit = 3) {
    $stmt = $pdo->prepare("
        SELECT id, user_id, title, message, type, severity, is_read, created_at
        FROM notifications
        WHERE is_dismissed = 0
        ORDER BY created_at DESC
        LIMIT :limit
    ");
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}





function getAllStudents($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM students ORDER BY name");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getStudents($pdo, $filters = []) {
    try {
        $sql = "SELECT * FROM students WHERE 1=1";
        $params = [];

        if (!empty($filters['program'])) {
            $sql .= " AND program = ?";
            $params[] = $filters['program'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (name LIKE ? OR student_id LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        // ---- sorting (whitelisted) ----
        $allowed = [
            'student_id' => 'student_id',
            'name'       => 'name',
            'cgpa'       => 'cgpa',
            'credits'    => 'credits', // completion %
        ];
        $by  = $allowed[$filters['sort_by'] ?? 'name'] ?? 'name';
        $dir = (strtoupper($filters['sort_dir'] ?? 'ASC') === 'DESC') ? 'DESC' : 'ASC';

        if ($by === 'cgpa') {
            // NULL CGPA last, then by CGPA, then name
            $sql .= " ORDER BY (cgpa IS NULL) ASC, cgpa $dir, name ASC";
        } elseif ($by === 'credits') {
            // Sort by completion percentage = completed_credits / total_credits
            // Handle divide-by-zero by pushing NULLs last
            $sql .= " ORDER BY ((completed_credits/NULLIF(total_credits,0)) IS NULL) ASC, ".
                    "(completed_credits/NULLIF(total_credits,0)) $dir, name ASC";
        } else {
            $sql .= " ORDER BY $by $dir, name ASC";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}


function getStudent($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function getCourses($pdo, $filters = []) {
    try {
        $sql = "SELECT * FROM courses WHERE 1=1";
        $params = [];

        if (!empty($filters['program'])) {
            $sql .= " AND program = ?";
            $params[] = $filters['program'];
        }
        if (!empty($filters['semester'])) {
            $sql .= " AND semester = ?";
            $params[] = $filters['semester'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (course_code LIKE ? OR name LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }

        // Sorting (whitelist)
        $allowed = [
            'course_code' => 'course_code',
            'name'        => 'name',
            'credits'     => 'credits',
            'program'     => 'program',
            'semester'    => 'semester',
            'status'      => 'status',
        ];
        $by  = $allowed[$filters['sort_by'] ?? 'course_code'] ?? 'course_code';
        $dir = (strtoupper($filters['sort_dir'] ?? 'ASC') === 'DESC') ? 'DESC' : 'ASC';

        $sql .= " ORDER BY $by $dir, name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Function to get collaborative notes for a student
function getCollaborativeNotes($pdo, $studentId) {
    $stmt = $pdo->prepare("SELECT * FROM collaborative_notes WHERE student_id = ?");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Function to add a collaborative note
function addCollaborativeNote($pdo, $studentId, $authorName, $content, $noteType, $isPrivate) {
    $stmt = $pdo->prepare("INSERT INTO collaborative_notes (student_id, author_name, content, note_type, is_private) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$studentId, $authorName, $content, $noteType, $isPrivate ? 1 : 0]);
}

function getStudentEnrollments(PDO $pdo, $studentId) {
    $stmt = $pdo->prepare("
        SELECT e.*, c.course_code, c.name AS course_name, c.credits
        FROM enrollments e
        INNER JOIN courses c ON e.course_id = c.id
        WHERE e.student_id = ?
        ORDER BY e.semester ASC, c.id ASC
    ");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function separateEnrollmentsByStatus($enrollments) {
    $completed = [];
    $exempted = [];
    $upcoming  = [];

    foreach ($enrollments as $e) {
        switch (strtolower($e['status'])) {
            case 'completed':
            case 'passed':
            case 'a+':
            case 'b':
                $completed[] = $e;
                break;
            case 'exempted':
            case 'transfer':
                $exempted[] = $e;
                break;
            case 'to take':
                $upcoming[] = $e;
                break;
            default:
                $completed[] = $e; // default to completed
        }
    }

    return [
        'completed' => $completed,
        'exempted'  => $exempted,
        'upcoming'  => $upcoming
    ];
}



function organizeEnrollmentsBySemester($enrollments) {
    $grouped = [];
    foreach ($enrollments as $course) {
        $sem = $course['semester'] ?? 'Unknown Semester';
        $grouped[$sem][] = $course;
    }
    return $grouped;
}

function calculateAcademicProgress($pdo, $studentId) {
    $stmt = $pdo->prepare("
        SELECT 
            SUM(c.credits) AS total_credits,
            AVG(gs.grade_point) AS gpa
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        LEFT JOIN grades_scale gs ON e.grade = gs.grade
        WHERE e.student_id = ?
    ");
    $stmt->execute([$studentId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}



function getUpcomingSemesterCourses($pdo, $program) {
    $stmt = $pdo->prepare("
        SELECT course_code, name, credits
        FROM courses
        WHERE program = ? 
          AND semester = (
              SELECT MIN(semester) FROM courses WHERE program = ?
          )
    ");
    $stmt->execute([$program, $program]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function getExemptionsByStatus(PDO $pdo, $studentId, $status) {
    $stmt = $pdo->prepare("
        SELECT e.*, c.course_code, c.name AS course_name
        FROM exemptions e
        INNER JOIN courses c ON e.course_id = c.id
        WHERE e.student_id = ? AND e.status = ?
        ORDER BY c.course_code ASC
    ");
    $stmt->execute([$studentId, $status]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Helper functions for display (colors)
function getGradeColor($grade) {
    if (in_array($grade, ['A+', 'A'])) return '#16a34a';
    if ($grade == 'B') return '#f59e0b';
    if ($grade == 'C') return '#ef4444';
    return '#64748b';
}

function getStatusColor($status) {
    $status = strtolower($status);
    return match($status) {
        'to take' => 'warning',
        'completed' => 'success',
        'exempted' => 'info',
        default => 'secondary',
    };
}


function sanitizeHtml($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    return date('M j, Y g:i A', strtotime($date));
}

function formatTime($dateString) {
    $date = new DateTime($dateString);
    $now = new DateTime();
    $diff = $now->diff($date);
    
    if ($diff->d == 0) {
        return $date->format('g:i A');
    } elseif ($diff->d == 1) {
        return 'Yesterday';
    } else {
        return $date->format('M j');
    }
}

function getStatusBadgeClass($status) {
    switch (strtolower($status)) {
        case 'active': return 'badge-success';
        case 'probation': return 'badge-danger';
        case 'dean list': return 'badge-purple';
        case 'graduated': return 'badge-info';
		case 'at risk' : return 'badge-warning';
        default: return 'badge-secondary';
    }
}

function getSeverityClass($severity) {
    switch (strtolower($severity)) {
        case 'high':
            return 'alert-danger';    // Red
        case 'medium':
            return 'alert-warning';   // Yellow
        case 'low':
        default:
            return 'alert-info';      // Blue
    }
}

function addStudent($student_id, $name, $email, $program, $intake, $cgpa, $completed_credits, $total_credits, $status) {
    global $pdo;

    $stmt = $pdo->prepare("INSERT INTO students 
        (student_id, name, email, program, intake, cgpa, completed_credits, total_credits, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    return $stmt->execute([
        $student_id,
        $name,
        $email,
        $program,
        $intake,
        $cgpa,
        $completed_credits,
        $total_credits,
        $status
    ]);
}

?>