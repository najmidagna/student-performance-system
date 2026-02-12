<?php
require_once __DIR__ . '/../config/database.php'; 
require_once __DIR__ . '/../includes/functions.php';

$filters = [
    'program'  => $_GET['program'] ?? '',
    'status'   => $_GET['status'] ?? '',
    'search'   => $_GET['search'] ?? '',
    'sort_by'  => $_GET['sort_by'] ?? 'name',
    'sort_dir' => $_GET['sort_dir'] ?? 'asc',
];


$students = getStudents($pdo, $filters);
$programs = array_unique(array_column($students, 'program'));

function sort_link_html($col, $label, $filters) {
    $currBy  = $filters['sort_by']  ?? 'name';
    $currDir = strtolower($filters['sort_dir'] ?? 'asc');
    $nextDir = ($currBy === $col && $currDir === 'asc') ? 'desc' : 'asc';

    // preserve other filters
    $qs = $_GET;
    $qs['page']     = 'students';
    $qs['sort_by']  = $col;
    $qs['sort_dir'] = $nextDir;

    $url   = '?' . http_build_query($qs);
    $arrow = ($currBy === $col) ? ($currDir === 'asc' ? ' ▲' : ' ▼') : '';

    return '<a class="sort-link" href="'.$url.'">'.$label.$arrow.'</a>';
}

?>

<div class="page-header">
    <h1>Student Management</h1>
    <p>Manage student records and track academic performance</p>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom: 2rem;">
    <div class="card-content">
        <form method="GET" class="filters">
            <input type="hidden" name="page" value="students">
            
            <div class="filter-group">
                <label>Search Students</label>
                <input type="text" name="search" class="form-input" placeholder="Search by name or ID..." 
                       value="<?= sanitizeHtml($filters['search']) ?>" style="min-width: 250px;">
            </div>
            
            <div class="filter-group">
                <label>Program</label>
                <select name="program" class="form-select">
                    <option value="">All Programs</option>
                    <?php foreach ($programs as $program): ?>
                        <option value="<?= sanitizeHtml($program) ?>" <?= $filters['program'] === $program ? 'selected' : '' ?>>
                            <?= sanitizeHtml($program) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label>Status</label>
                <select name="status" class="form-select">
						<option value="">All Statuses</option>
						<option value="active"     <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
						<option value="probation"  <?= $filters['status'] === 'probation' ? 'selected' : '' ?>>Probation</option>
						<option value="suspended"  <?= $filters['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
						<option value="at risk"    <?= $filters['status'] === 'at risk' ? 'selected' : '' ?>>At Risk</option>
						<option value="dean list"  <?= $filters['status'] === 'dean list' ? 'selected' : '' ?>>Dean's List</option>
						<option value="graduated"  <?= $filters['status'] === 'graduated' ? 'selected' : '' ?>>Graduated</option>
				</select>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>
            
            <a href="?page=students" class="btn btn-secondary">
                <i class="fas fa-times"></i> Clear
            </a>
        </form>
    </div>
</div>

<!-- Students Table -->
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Students (<?= count($students) ?>)</h2>
        <div class="gap-2 flex">
            <button class="btn btn-success btn-sm" onclick="showAddStudentModal()">
                <i class="fas fa-plus"></i> Add Student
            </button>
            <a href="?page=data-import" class="btn btn-outline btn-sm">
                <i class="fas fa-upload"></i> Import Data
            </a>
        </div>
    </div>
    <div class="card-content" style="padding: 0;">
        <?php if (empty($students)): ?>
            <div style="text-align: center; padding: 3rem; color: #64748b;">
                <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                <h3>No Students Found</h3>
                <p>Try adjusting your filters or add new students to get started.</p>
                <button class="btn btn-primary" onclick="showAddStudentModal()">
                    <i class="fas fa-plus"></i> Add First Student
                </button>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th><?= sort_link_html('student_id','Student ID', $filters) ?></th>
							<th><?= sort_link_html('name','Name', $filters) ?></th>
                            <th>Program</th>
                            <th><?= sort_link_html('cgpa','CGPA', $filters) ?></th>
                            <th><?= sort_link_html('credit','Credits', $filters) ?></th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <strong><?= sanitizeHtml($student['student_id']) ?></strong>
                                </td>
                                <td>
                                    <div>
                                        <div style="font-weight: 600;"><?= sanitizeHtml($student['name']) ?></div>
                                        <?php if ($student['email']): ?>
                                            <div style="font-size: 0.8rem; color: #64748b;"><?= sanitizeHtml($student['email']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?= sanitizeHtml($student['program']) ?></td>
                                <td>
                                    <?php if ($student['cgpa']): ?>
                                        <span style="font-weight: 600; color: <?= $student['cgpa'] >= 3.75 ? '#10b981' : ($student['cgpa'] < 2.5 ? '#ef4444' : '#6b7280') ?>;">
                                            <?= $student['cgpa'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-size: 0.875rem;">
                                     <!-- <?= $student['completed_credits'] ?>/<?= $student['total_credits'] ?>-->
                                        <div style="font-size: 0.75rem; color: #64748b;">
                                            <?= round(($student['completed_credits'] / $student['total_credits']) * 100) ?>% Complete
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= getStatusBadgeClass($student['status']) ?>">
                                        <?= ucfirst($student['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <a href="?page=student-profile&id=<?= $student['id'] ?>" class="btn btn-outline btn-sm" title="View Profile">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button class="btn btn-outline btn-sm" onclick="editStudent(<?= $student['id'] ?>)">
										<i class="fas fa-edit"></i>
										</button>


                                        <a href="?page=collaboration&student_id=<?= $student['id'] ?>" class="btn btn-outline btn-sm" title="Open Live Chat">
                                            <i class="fas fa-comments"></i>
                                        </a>
										<button class="btn btn-outline btn-sm" onclick="deleteStudent(<?= (int)$student['id'] ?>)" title="Delete">
										<i class="fas fa-trash"></i>
										</button>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Student Modal -->
<div id="addStudentModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add New Student</h3>
            <button class="modal-close" onclick="hideAddStudentModal()">&times;</button>
        </div>
        <form id="addStudentForm" onsubmit="addStudent(event)">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Student ID</label>
                    <input type="text" name="student_id" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Program</label>
                        <select name="program" class="form-select" required>
                            <option value="">Select Program</option>
                            <option value="UEIS">UEIS</option>
                        </select>
                    </div>
					<div class="form-group">
							<label class="form-label">Intake (optional)</label>
								<input type="text" name="intake" class="form-input" placeholder="e.g., 2025-01">
								</div>

                    
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="probation">Probation</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">CGPA</label>
                        <input type="number" name="cgpa" class="form-input" step="0.01" min="0" max="4">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Completed Credits</label>
                        <input type="number" name="completed_credits" class="form-input" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Total Credits</label>
                        <input type="number" name="total_credits" class="form-input" value="120" min="1">
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideAddStudentModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Student</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Student Modal -->
<div id="editStudentModal" class="modal" style="display:none;">
  <div class="modal-content">
    <!-- Header -->
    <div class="modal-header">
      <h3>Edit Student</h3>
      <button type="button" class="modal-close" onclick="hideEditStudentModal()">&times;</button>
    </div>

    <!-- Form -->
    <form id="editStudentForm" onsubmit="updateStudent(event)">
      <!-- Hidden ID -->
      <input type="hidden" id="edit-id" name="id">

      <div class="modal-body">
        <!-- Student ID & Name -->
        <div class="form-row">
          <div class="form-group">
            <label for="edit-student-id" class="form-label">Student ID</label>
            <input type="text" id="edit-student-id" name="student_id" class="form-input" readonly>
          </div>
          <div class="form-group">
            <label for="edit-name" class="form-label">Name</label>
            <input type="text" id="edit-name" name="name" class="form-input" required>
          </div>
        </div>

        <!-- Email -->
        <div class="form-group">
          <label for="edit-email" class="form-label">Email</label>
          <input type="email" id="edit-email" name="email" class="form-input" required>
        </div>

        <!-- Program & Intake -->
        <div class="form-row">
          <div class="form-group">
            <label for="edit-program" class="form-label">Program</label>
            <input type="text" id="edit-program" name="program" class="form-input" required>
          </div>
          <div class="form-group">
            <label for="edit-intake" class="form-label">Intake</label>
            <input type="text" id="edit-intake" name="intake" class="form-input" required>
          </div>
        </div>

        <!-- CGPA & Status -->
        <div class="form-row">
          <div class="form-group">
            <label for="edit-cgpa" class="form-label">CGPA</label>
            <input type="number" id="edit-cgpa" name="cgpa" class="form-input" step="0.01" min="0" max="4" required>
          </div>
          <div class="form-group">
            <label for="edit-status" class="form-label">Status</label>
            <select id="edit-status" name="status" class="form-select" required>
              <option value="Active">Active</option>
              <option value="Probation">Probation</option>
              <option value="Graduated">Graduated</option>
            </select>
          </div>
        </div>

        <!-- Credits -->
        <div class="form-row" style="margin-top:1rem;">
          <div class="form-group">
            <label for="edit-completed-credits" class="form-label">Completed Credits</label>
            <input type="number" id="edit-completed-credits" name="completed_credits" class="form-input" min="0" required>
          </div>
          <div class="form-group">
            <label for="edit-total-credits" class="form-label">Total Credits</label>
            <input type="number" id="edit-total-credits" name="total_credits" class="form-input" min="1" required>
          </div>
        </div>

      </div>

      <!-- Footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="hideEditStudentModal()">Cancel</button>
        <button type="submit" class="btn btn-primary">Update</button>
      </div>
    </form>
  </div>
</div>






<style>
.sort-link { color: inherit; text-decoration: none; }

.sort-link:hover { text-decoration: underline; }
  
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white;
    border-radius: 0.5rem;
    max-width: 600px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #64748b;
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    padding: 1.5rem;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
}
</style>

<script>
// Build a base URL like "/IWD/iwd25/spms_xampp_left_sidebar"
const ROOT_PATH = "<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') ?>";
const BASE_URL  = window.location.origin + ROOT_PATH;
const INDEX_API = BASE_URL + "/index.php";

const ADD_API    = INDEX_API + "?api=add_student";
const GET_API    = INDEX_API + "?api=get_student";
const UPDATE_API = INDEX_API + "?api=update_student";
const DELETE_API = INDEX_API + "?api=delete_student";


function deleteStudent(id) {
  if (!confirm('Delete this student? This cannot be undone.')) return;

  const body = new URLSearchParams({ id: String(id) });

  fetch(DELETE_API, { method: 'POST', body })
    .then(async res => {
      const text = await res.text();
      let data; try { data = JSON.parse(text); } catch { throw new Error('Server did not return JSON:\n' + text); }
      if (!res.ok || !data.success) throw new Error(data.message || 'Unknown error');
      location.reload();
    })
    .catch(err => {
      console.error('Delete student error:', err);
      alert('Error deleting student:\n' + err.message);
    });
}

function showAddStudentModal() {
  document.getElementById('addStudentModal').style.display = 'flex';
}

function hideAddStudentModal() {
  document.getElementById('addStudentModal').style.display = 'none';
  document.getElementById('addStudentForm').reset();
}

function addStudent(event) {
  event.preventDefault();
  const form = event.target;
  const formData = new FormData(form);

  fetch(ADD_API, { method: 'POST', body: formData })
    .then(async (res) => {
      const text = await res.text();
      let data;
      try { data = JSON.parse(text); }
      catch { throw new Error('Server did not return JSON:\n' + text); }
      if (!res.ok || !data.success) throw new Error(data.message || 'Unknown error');
      hideAddStudentModal();
      location.reload();
    })
    .catch(err => {
      console.error('Add student error:', err);
      alert('Error adding student:\n' + err.message);
    });
}

function viewStudent(id) {
  window.open('student-profile.php?id=' + id, '_blank');
}

function showEditStudentModal(student) {
    document.getElementById('edit-student-id').value = student.id;
    document.getElementById('edit-student-idcode').value = student.student_id;
    document.getElementById('edit-name').value = student.name;
    document.getElementById('edit-email').value = student.email;
    document.getElementById('edit-program').value = student.program;
    document.getElementById('edit-intake').value = student.intake;
    document.getElementById('edit-cgpa').value = student.cgpa;
    document.getElementById('edit-status').value = student.status;

    document.getElementById('editStudentModal').style.display = "flex";
}



function hideEditStudentModal() {
  document.getElementById('editStudentModal').style.display = 'none';
}

function editStudent(id) {
    const url = GET_API + "&id=" + id;

    fetch(url)
        .then(res => res.json())
        .then(student => {
            if (!student || !student.student) {
                alert("Student not found");
                return;
            }

            const s = student.student; // your API returns { student: {...} }

            // Fill modal fields with correct IDs
            document.getElementById("edit-id").value = s.id;
            document.getElementById("edit-student-id").value = s.student_id;
            document.getElementById("edit-name").value = s.name;
            document.getElementById("edit-email").value = s.email;
            document.getElementById("edit-program").value = s.program;
            document.getElementById("edit-intake").value = s.intake;
            document.getElementById("edit-cgpa").value = s.cgpa;
            document.getElementById("edit-status").value = s.status;
			document.getElementById("edit-completed-credits").value = student.completed_credits;
			document.getElementById("edit-total-credits").value = student.total_credits;


            // Show modal
            document.getElementById("editStudentModal").style.display = "flex";
        })
        .catch(err => {
            console.error("Error fetching student:", err);
            alert("Error fetching student");
        });
}





function updateStudent(event) {
  event.preventDefault();
  const form = event.target;
  const formData = new FormData(form);

  fetch(UPDATE_API, { method: 'POST', body: formData })
    .then(async (res) => {
      const text = await res.text();
      let data; 
      try { data = JSON.parse(text); } 
      catch { throw new Error('Server did not return JSON:\n' + text); }
      if (!res.ok || !data.success) throw new Error(data.message || 'Unknown error');
      hideEditStudentModal();
      location.reload();
    })
    .catch(err => {
      console.error('Update student error:', err);
      alert('Error updating student:\n' + err.message);
    });
}

</script>
