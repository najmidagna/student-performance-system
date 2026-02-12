<?php
require_once __DIR__ . '/../includes/functions.php';

$studentId = $_GET['id'] ?? null;
if (!$studentId) {
    header('Location: ?page=students');
    exit;
}

$student = getStudent($pdo, $studentId);
if (!$student) {
    header('Location: ?page=students');
    exit;
}

$exemptedCourses = getExemptionsByStatus($pdo, $studentId, 'exempted');
$creditTransferredCourses = getExemptionsByStatus($pdo, $studentId, 'credit transferred');

// Fetch all relevant data
$enrollments = getStudentEnrollments($pdo, $studentId);
$semesterData = organizeEnrollmentsBySemester($enrollments);
//$exemptedCourses = getExemptedCourses($pdo, $studentId);
$academicProgress = calculateAcademicProgress($pdo, $studentId);
$upcomingSemester = getUpcomingSemesterCourses($pdo, $student['program']);
function calculateSemesterCGPAs($semesterData) {
    $cgpas = [];

    foreach ($semesterData as $semester => $grades) {
        if (!empty($grades)) {
            // Example: assume $grades is an array of numbers
            $cgpas[$semester] = array_sum($grades) / count($grades);
        } else {
            // No data → assign 0
            $cgpas[$semester] = 0;
        }
    }

    return $cgpas;
}
?>


<div class="page-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h1><?= sanitizeHtml($student['name']) ?></h1>
            <p>Student ID: <?= sanitizeHtml($student['student_id']) ?> | Program: <?= sanitizeHtml($student['program']) ?></p>
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <a href="?page=students" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Students
            </a>
            <button class="btn btn-primary" onclick="showAssignCoursesModal()">
                <i class="fas fa-plus"></i> Assign Courses
            </button>
        </div>
    </div>
</div>

<!-- Assign Courses Modal -->
<div id="assignCoursesModal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width:500px;">
        <div class="modal-header">
            <h3>Assign Courses</h3>
            <button class="modal-close" onclick="hideAssignCoursesModal()">&times;</button>
        </div>

        <div class="modal-body">
            <p>Enter semester for these courses:</p>
            <input type="text" id="assign-semester" class="form-input" placeholder="e.g., Semester 1" style="margin-bottom:1rem; width:100%;">

            <p>Select courses to assign to <?= sanitizeHtml($student['name']) ?>:</p>
            <div id="availableCoursesList">
                <!-- Courses will load here -->
            </div>
        </div>

        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideAssignCoursesModal()">Cancel</button>
            <button class="btn btn-primary" onclick="assignSelectedCourses()">Assign Selected</button>
        </div>
    </div>
</div>




<!-- Student Overview Cards -->
<div class="metrics-grid" style="margin-bottom: 2rem;">
    <div class="metric-card">
        <div class="metric-icon">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="metric-value"><?= number_format($student['cgpa'], 2) ?></div>
        <div class="metric-label">Current CGPA</div>
    </div>
    
    <div class="metric-card">
        <div class="metric-icon">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <div class="metric-value"><?= $student['completed_credits'] ?></div>
        <div class="metric-label">Completed Credits</div>
    </div>
    
    <div class="metric-card">
        <div class="metric-icon">
            <i class="fas fa-calendar-alt"></i>
        </div>
        <div class="metric-value"><?= $student['semester'] ?? 'Current' ?></div>
        <div class="metric-label">Semester</div>
    </div>
    
    <div class="metric-card 
    <?= $student['cgpa'] >= 3.75 ? 'success' : 
        ($student['cgpa'] < 2.0 ? 'danger' : 
            ($student['cgpa'] < 2.5 ? 'warning' : '')) ?>">

        <div class="metric-icon">
            <i class="fas fa-award"></i>
        </div>
        <div class="metric-value">
            <?= $student['cgpa'] >= 3.75 && $student['completed_credits'] >= 12 ? "Dean's List" : 
    ($student['cgpa'] < 2.0 ? 'Probation' : 
        ($student['cgpa'] < 2.5 ? 'At Risk' : 'Good Standing')) ?>

        </div>
        <div class="metric-label">Academic Status</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-bottom: 2rem;">
    
   <!-- Modules Taken -->
<!-- Modules Taken -->
<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><h2>Modules Taken</h2></div>
    <div class="card-content">
        <?php if (empty($semesterData)): ?>
            <p style="color:#64748b; text-align:center; padding:2rem;">No completed modules</p>
        <?php else: ?>
            <?php foreach ($semesterData as $semester => $courses): ?>
                <h3>Semester <?= sanitizeHtml($semester) ?></h3>
                <table class="table" style="width:100%; margin-bottom:1rem;">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Credits</th>
                            <th>Grade</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><?= sanitizeHtml($course['course_code']) ?></td>
                                <td><?= sanitizeHtml($course['course_name']) ?></td>
                                <td><?= $course['credits'] ?></td>
                                <td>
                                    <?= $course['grade'] ?? '-' ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?= getStatusColor($course['status']) ?>">
                                        <?= ucfirst($course['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

   <!-- Side Column -->
<div>
    <!-- GPA & Degree Progress -->
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-header"><h3>Degree Progress</h3></div>
        <div class="card-content">
            <div class="progress-bar">
                <div class="progress-fill" 
                     style="width: <?= ($student['completed_credits'] / $student['total_credits']) * 100 ?>%">
                </div>
            </div>
            <div style="margin-top:0.5rem; font-size:0.875rem; text-align:center;">
                <?= $student['completed_credits'] ?> / <?= $student['total_credits'] ?> credits
                (<?= number_format(($student['completed_credits'] / $student['total_credits']) * 100, 1) ?>%)
            </div>
        </div>
    </div>

    <!-- CGPA Trend Card (Smaller) -->
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-header"><h3>CGPA Trend</h3></div>
        <div class="card-content">
            <div class="chart-container" style="height:200px; width:100%;">
                <canvas id="cgpaChartSide"></canvas>
            </div>
        </div>
    </div>

    <!-- Exempted Courses -->
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-header"><h3>Exempted Courses</h3></div>
        <div class="card-content">
            <?php if (empty($exemptedCourses)): ?>
                <p>No exempted courses</p>
            <?php else: ?>
                <table class="table">
                    <tr><th>Code</th><th>Name</th></tr>
                    <?php foreach ($exemptedCourses as $course): ?>
                    <tr>
                        <td><?= sanitizeHtml($course['course_code']) ?></td>
                        <td><?= sanitizeHtml($course['course_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Credit Transferred Courses -->
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-header"><h3>Credit Transferred Courses</h3></div>
        <div class="card-content">
            <?php if (empty($creditTransferredCourses)): ?>
                <p>No credit transferred courses</p>
            <?php else: ?>
                <table class="table">
                    <tr><th>Code</th><th>Name</th></tr>
                    <?php foreach ($creditTransferredCourses as $course): ?>
                    <tr>
                        <td><?= sanitizeHtml($course['course_code']) ?></td>
                        <td><?= sanitizeHtml($course['course_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upcoming Semester -->
    <div class="card">
        <div class="card-header"><h3>Planned Next Semester</h3></div>
        <div class="card-content">
            <?php if (empty($upcomingSemester)): ?>
                <p style="color:#64748b; font-size:0.875rem;">No planned modules</p>
            <?php else: ?>
                <?php foreach ($upcomingSemester as $course): ?>
                    <div style="padding:0.5rem; border-left:3px solid #3b82f6; background:#f8fafc; margin-bottom:0.5rem;">
                        <div style="font-weight:600; font-size:0.875rem;"><?= sanitizeHtml($course['course_code']) ?></div>
                        <div style="font-size:0.75rem; color:#64748b;">
                            <?= sanitizeHtml($course['name']) ?> (<?= $course['credits'] ?> credits)
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  document.addEventListener("DOMContentLoaded", function () {
  const semesterData = {
    "Semester 1": [3.2, 3.5, 3.0],
    "Semester 2": [2.1, 2.2, 2.0],
    "Semester 3": [2.8, 3.0, 3.1],
    "Semester 4": [3.5, 3.4, 3.6]
  };

  function calculateSemesterCGPAs(data) {
    const result = {};
    for (const semester in data) {
      const grades = data[semester];
      result[semester] = grades.length > 0 
        ? grades.reduce((a, b) => a + b, 0) / grades.length 
        : null;
    }
    return result;
  }

  const semesterCGPAs = calculateSemesterCGPAs(semesterData);

  const ctxSide = document.getElementById('cgpaChartSide').getContext('2d');
  const cgpaChartSide = new Chart(ctxSide, {
      type: 'line',
      data: {
          labels: Object.keys(semesterCGPAs),
          datasets: [{
              label: 'CGPA',
              data: Object.values(semesterCGPAs),
              borderColor: '#10b981',
              backgroundColor: 'rgba(16,185,129,0.1)',
              fill: true,
              tension: 0.3
          }]
      },
      options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: { y: { min: 0, max: 4 } }
      }
  });
});

const studentId = <?= $student['id'] ?>;

function showAssignCoursesModal() {
    document.getElementById('assignCoursesModal').style.display = 'flex';
    loadAvailableCourses();
}

function hideAssignCoursesModal() {
    document.getElementById('assignCoursesModal').style.display = 'none';
}

// Load courses not yet taken
function loadAvailableCourses() {
    fetch(`api/get_available_courses.php?student_id=${studentId}`)
    .then(res => res.json())
    .then(data => {
        const container = document.getElementById('availableCoursesList');
        container.innerHTML = '';

        if(data.success && data.courses.length > 0) {
            data.courses.forEach(course => {
                const checkbox = document.createElement('div');
                checkbox.innerHTML = `
                    <label style="display:block; margin-bottom:0.5rem;">
                        <input type="checkbox" value="${course.id}"> ${course.course_code} - ${course.name}
                    </label>
                `;
                container.appendChild(checkbox);
            });
        } else {
            container.innerHTML = '<p>No available courses to assign.</p>';
        }
    });
}

// Assign selected courses
function assignSelectedCourses() {
    const semester = document.getElementById('assign-semester').value.trim();
    const checkboxes = document.querySelectorAll('#availableCoursesList input[type="checkbox"]:checked');
    const selectedCourseIds = Array.from(checkboxes).map(cb => cb.value);

    if (!semester) {
        alert('Please enter a semester.');
        return;
    }

    if (selectedCourseIds.length === 0) {
        alert('Please select at least one course.');
        return;
    }

    fetch('api/assign_course.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            student_id: studentId, 
            course_ids: selectedCourseIds,
            semester: semester
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            hideAssignCoursesModal();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
}


</script>



<style>
/* Progress bar styles */
.progress-bar {
    width: 100%;
    height: 12px;
    background-color: #e2e8f0;
    border-radius: 6px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #3b82f6, #10b981);
    transition: width 0.3s ease;
}

/* Semester section card */
.semester-section {
    border-radius: 0.5rem;
    padding: 1rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}

/* Modal overlay */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    display: none; /* hidden by default */
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

/* Modal content box */
.modal-content {
    background: #fff;
    padding: 1rem;
    border-radius: 0.5rem;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}

/* Modal header, body, footer spacing */
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 0.5rem;
}

.modal-body {
    padding: 1rem 0;
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    padding-top: 0.5rem;
}
</style>
