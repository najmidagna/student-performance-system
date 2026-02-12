<?php
// Dashboard with existing data

// Use metrics from main index.php
$totalStudents       = $metrics['totalStudents'] ?? 0;
$averageCGPA         = $metrics['averageCGPA'] ?? '0.00';
$studentsOnProbation = $metrics['atRiskStudents'] ?? 0;
$deansListStudents   = $metrics['deansListStudents'] ?? 0;

// Get students from database
try {
    $stmt = $pdo->query("SELECT * FROM students ORDER BY name LIMIT 10");
    $recentStudents = $stmt->fetchAll();
} catch (Exception $e) {
    $recentStudents = [];
}

// === Module Breakdown Section ===
try {
    $stmt = $pdo->query("SELECT * FROM courses ORDER BY course_code");
    $allCourses = $stmt->fetchAll();
} catch (Exception $e) {
    $allCourses = [];
}

$recentNotifications = getRecentNotifications($pdo, 3);

// Detect current & next semester (cycle Jan, Mar, Jun, Aug)
$semesterOrder   = ["Jan", "Mar", "Jun", "Aug"];
$currentSemester = date("M");
if (!in_array($currentSemester, $semesterOrder)) {
    $currentSemester = "Jan"; 
}
$currIndex    = array_search($currentSemester, $semesterOrder);
$nextSemester = $semesterOrder[($currIndex+1) % count($semesterOrder)];

$currentSemesterCourses = array_filter($allCourses, fn($c) => $c['semester'] === $currentSemester);
$nextSemesterCourses    = array_filter($allCourses, fn($c) => $c['semester'] === $nextSemester);
$remainingCourses       = array_filter($allCourses, fn($c) => $c['semester'] !== $currentSemester && $c['semester'] !== $nextSemester);

// === Summary Report Section ===
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM students WHERE cgpa < 2.0");
    $atRiskCount = $stmt->fetchColumn();
} catch (Exception $e) {
    $atRiskCount = 0;
}

try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM students s 
        WHERE NOT EXISTS (
            SELECT 1 FROM enrollments e 
            WHERE e.student_id = s.id AND e.semester = :sem
        )
    ");
    $stmt->execute(['sem' => $currentSemester]);
    $unregisteredCount = $stmt->fetchColumn();
} catch (Exception $e) {
    $unregisteredCount = 0;
}

$currentCourseCount = count($currentSemesterCourses);

// === Dean's List & Probation Students ===
try {
    $stmt = $pdo->query("SELECT id, name, student_id, program, cgpa FROM students WHERE cgpa >= 3.5 ORDER BY cgpa DESC LIMIT 3");
    $deansList = $stmt->fetchAll();
} catch (Exception $e) {
    $deansList = [];
}

try {
    $stmt = $pdo->query("SELECT id, name, student_id, program, cgpa FROM students WHERE cgpa < 2.0 ORDER BY cgpa ASC LIMIT 3");
    $probationList = $stmt->fetchAll();
} catch (Exception $e) {
    $probationList = [];
}
?>

<div class="page-header">
    <h1>Academic Dashboard</h1>
    <p>Overview of student performance and key metrics</p>
</div>

<!-- Key Metrics -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-icon"><i class="fas fa-users"></i></div>
        <div class="metric-value"><?= $totalStudents ?></div>
        <div class="metric-label">Total Students</div>
    </div>
    
    <div class="metric-card success">
        <div class="metric-icon"><i class="fas fa-chart-line"></i></div>
        <div class="metric-value"><?= $averageCGPA ?></div>
        <div class="metric-label">Average CGPA</div>
    </div>
    
    <div class="metric-card warning">
        <div class="metric-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="metric-value"><?= $studentsOnProbation ?></div>
        <div class="metric-label">At Risk Students</div>
    </div>
    
    <div class="metric-card success">
        <div class="metric-icon"><i class="fas fa-award"></i></div>
        <div class="metric-value"><?= $deansListStudents ?></div>
        <div class="metric-label">Dean's List</div>
    </div>
</div>

<!-- Charts and Analytics -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-bottom: 2rem;">
<!-- CGPA Trends Chart -->
<div class="card">
<div class="card-header">
<h2>CGPA Trends</h2>
</div>
<div class="card-content">
<img src="cgpa_trends.png" alt="CGPA Trends" style="width:100%; height:auto;">
</div>
</div>
    
    <!-- Dean’s List & Probation Box -->
    <div class="card">
        <div class="card-header"><h2>Student Highlights</h2></div>
        <div class="card-content" style="display: grid; gap: 1rem;">
            
            <!-- Dean’s List -->
            <div>
                <h3 style="margin-bottom:0.5rem;">🏆 Dean's List</h3>
                <?php if (empty($deansList)): ?>
                    <p style="color:#64748b;">No students found</p>
                <?php else: ?>
                    <ul style="list-style:none; padding:0; margin:0;">
                        <?php foreach ($deansList as $student): ?>
                            <li style="padding:0.4rem 0; border-bottom:1px solid #e2e8f0;">
                                <a href="?page=student-profile&id=<?= $student['id'] ?>" style="text-decoration:none; color:#2563eb; font-weight:600;">
                                    <?= sanitizeHtml($student['name']) ?>
                                </a>
                                <span style="font-size:0.85rem; color:#64748b;">(<?= $student['student_id'] ?> • <?= $student['program'] ?>)</span>
                                <div style="font-size:0.8rem; color:#10b981;">CGPA: <?= $student['cgpa'] ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div style="margin-top:0.5rem; text-align:right;">
                        <a href="?page=students&filter=deanslist" class="btn btn-outline btn-sm"><i class="fas fa-arrow-right"></i> View All</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Probation -->
            <div>
                <h3 style="margin-bottom:0.5rem;">⚠️ Probation</h3>
                <?php if (empty($probationList)): ?>
                    <p style="color:#64748b;">No students found</p>
                <?php else: ?>
                    <ul style="list-style:none; padding:0; margin:0;">
                        <?php foreach ($probationList as $student): ?>
                            <li style="padding:0.4rem 0; border-bottom:1px solid #e2e8f0;">
                                <a href="?page=student-profile&id=<?= $student['id'] ?>" style="text-decoration:none; color:#dc2626; font-weight:600;">
                                    <?= sanitizeHtml($student['name']) ?>
                                </a>
                                <span style="font-size:0.85rem; color:#64748b;">(<?= $student['student_id'] ?> • <?= $student['program'] ?>)</span>
                                <div style="font-size:0.8rem; color:#ef4444;">CGPA: <?= $student['cgpa'] ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div style="margin-top:0.5rem; text-align:right;">
                        <a href="?page=students&filter=probation" class="btn btn-outline btn-sm"><i class="fas fa-arrow-right"></i> View All</a>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- ===== Module Breakdown Section ===== -->
<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
        <h2>📘 Module Breakdown</h2>
        <a href="?page=courses" class="btn btn-outline btn-sm"><i class="fas fa-arrow-right"></i> View All</a>
    </div>
    <div class="card-content" style="display: grid; grid-template-columns: repeat(3,1fr); gap: 1.5rem;">
        
        <!-- Current Semester -->
        <div>
            <h3>Current Semester (<?= $currentSemester ?>)</h3>
            <?php if (empty($currentSemesterCourses)): ?>
                <p style="color:#64748b;">No courses found</p>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach (array_slice($currentSemesterCourses, 0, 5) as $course): ?>
                        <li style="padding:0.4rem 0; border-bottom:1px solid #e2e8f0;">
                            <strong><?= sanitizeHtml($course['course_code']) ?></strong> - <?= sanitizeHtml($course['name']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($currentSemesterCourses) > 5): ?>
                    <div style="margin-top:0.5rem; text-align:right;">
                        <a href="?page=courses&semester=<?= $currentSemester ?>" class="btn btn-outline btn-sm">View All</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <!-- Next Semester -->
        <div>
            <h3>Next Semester (<?= $nextSemester ?>)</h3>
            <?php if (empty($nextSemesterCourses)): ?>
                <p style="color:#64748b;">No courses found</p>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach (array_slice($nextSemesterCourses, 0, 5) as $course): ?>
                        <li style="padding:0.4rem 0; border-bottom:1px solid #e2e8f0;">
                            <strong><?= sanitizeHtml($course['course_code']) ?></strong> - <?= sanitizeHtml($course['name']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($nextSemesterCourses) > 5): ?>
                    <div style="margin-top:0.5rem; text-align:right;">
                        <a href="?page=courses&semester=<?= $nextSemester ?>" class="btn btn-outline btn-sm">View All</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <!-- Remaining Subjects -->
        <div>
            <h3>Remaining Subjects</h3>
            <?php if (empty($remainingCourses)): ?>
                <p style="color:#64748b;">No remaining courses</p>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach (array_slice($remainingCourses, 0, 5) as $course): ?>
                        <li style="padding:0.4rem 0; border-bottom:1px solid #e2e8f0;">
                            <strong><?= sanitizeHtml($course['course_code']) ?></strong> - <?= sanitizeHtml($course['name']) ?> (<?= $course['semester'] ?>)
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($remainingCourses) > 5): ?>
                    <div style="margin-top:0.5rem; text-align:right;">
                        <a href="?page=courses&filter=remaining" class="btn btn-outline btn-sm">View All</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>


<!-- ===== Summary Report Section ===== -->
<div class="card" style="margin-top:2rem;">
    <div class="card-header"><h2>📊 Summary Report</h2></div>
    <div class="card-content">
        <ul style="list-style:none; padding:0; margin:0;">
            <li style="padding:0.6rem 0; border-bottom:1px solid #e2e8f0;">
                <i class="fas fa-user-graduate" style="color:#ef4444;"></i> 
                <strong><?= $atRiskCount ?></strong> Students at Risk (CGPA < 2.0)
            </li>
            <li style="padding:0.6rem 0; border-bottom:1px solid #e2e8f0;">
                <i class="fas fa-book" style="color:#f59e0b;"></i> 
                <strong><?= $unregisteredCount ?></strong> Students not registered in <?= $currentSemester ?> courses
            </li>
            <li style="padding:0.6rem 0; border-bottom:1px solid #e2e8f0;">
                <i class="fas fa-layer-group" style="color:#3b82f6;"></i> 
                <strong><?= $currentCourseCount ?></strong> Courses offered this semester
            </li>
        </ul>
        <div style="margin-top:1rem; text-align:right;">
            <a href="?page=reports" class="btn btn-outline btn-sm">
                <i class="fas fa-file-alt"></i> View Full Report
            </a>
        </div>
    </div>
</div>

<!-- Recent Students -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
    <!-- Recent Students -->
    <div class="card">
        <div class="card-header"><h2>Recent Student Updates</h2></div>
        <div class="card-content">
            <?php if (empty($recentStudents)): ?>
                <p class="text-center" style="color: #64748b; padding: 2rem;">No students found</p>
            <?php else: ?>
                <?php foreach (array_slice($recentStudents, 0, 5) as $student): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 0; border-bottom: 1px solid #f1f5f9;">
                        <div>
                            <div style="font-weight: 600; color: #1e293b;"><?= sanitizeHtml($student['name']) ?></div>
                            <div style="font-size: 0.875rem; color: #64748b;"><?= sanitizeHtml($student['student_id']) ?> • <?= sanitizeHtml($student['program']) ?></div>
                        </div>
                        <div style="text-align: right;">
                            <div class="badge <?= getStatusBadgeClass($student['status']) ?>">
                                <?= ucfirst($student['status']) ?>
                            </div>
                            <?php if ($student['cgpa']): ?>
                                <div style="font-size: 0.875rem; color: #64748b; margin-top: 0.25rem;">
                                    CGPA: <?= $student['cgpa'] ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div style="margin-top: 1rem; text-align: center;">
                <a href="?page=students" class="btn btn-outline btn-sm"><i class="fas fa-arrow-right"></i> View All Students</a>
            </div>
        </div>
    </div>
    
    <!-- Smart Notifications -->
    <div class="card">
    <div class="card-header"><h2>Smart Notifications</h2></div>
    <div class="card-content">
        <?php if (empty($recentNotifications)): ?>
            <div style="text-align: center; padding: 2rem; color: #64748b;">
                <i class="fas fa-bell-slash" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                <p>No recent notifications</p>
            </div>
        <?php else: ?>
            <?php foreach ($recentNotifications as $notification): ?>
    <div class="alert <?= getSeverityClass($notification['severity']) ?>" style="margin-bottom: 1rem;">
        <div style="display: flex; align-items: start; gap: 0.75rem;">
            <i class="fas fa-<?= $notification['severity'] === 'high' ? 'exclamation-triangle' : ($notification['severity'] === 'medium' ? 'exclamation-circle' : 'info-circle') ?>"></i>
            <div style="flex: 1;">
                <h4 style="margin: 0 0 0.25rem 0; font-size: 0.875rem; font-weight: 600;">
                    <?= sanitizeHtml($notification['title']) ?>
                </h4>
                <p style="margin: 0; font-size: 0.8rem; opacity: 0.9;"><?= sanitizeHtml($notification['message']) ?></p>
                <small style="font-size: 0.75rem; opacity: 0.7;"><?= formatDate($notification['created_at']) ?></small>
            </div>
        </div>
    </div>
<?php endforeach; ?>

        <?php endif; ?>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    // CGPA Trends Chart
    const cgpaCtx = document.getElementById('cgpaChart').getContext('2d');
    new Chart(cgpaCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($cgpaTrends, 'period')) ?>,
            datasets: [
                {
                    label: 'Average CGPA',
                    data: <?= json_encode(array_column($cgpaTrends, 'average')) ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4
                },
                {
                    label: 'Top 25%',
                    data: <?= json_encode(array_column($cgpaTrends, 'top25')) ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4
                },
                {
                    label: 'At Risk',
                    data: <?= json_encode(array_column($cgpaTrends, 'atRisk')) ?>,
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 4.0
                }
            }
        }
    });
    
    // Program Distribution Chart
    const programCtx = document.getElementById('programChart').getContext('2d');
    new Chart(programCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($programDistribution, 'program')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($programDistribution, 'count')) ?>,
                backgroundColor: [
                    '#3b82f6',
                    '#10b981',
                    '#f59e0b',
                    '#ef4444',
                    '#8b5cf6'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        }
    });
});

function generateSmartNotifications() {
    fetch('api/generate-notifications.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    })
    .catch(error => console.error('Error:', error));
}
</script>