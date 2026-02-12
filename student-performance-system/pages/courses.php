<?php

$filters = [
  'program'  => $_GET['program'] ?? '',
  'semester' => $_GET['semester'] ?? '',
  'search'   => $_GET['search'] ?? '',
  'sort_by'  => $_GET['sort_by'] ?? 'course_code',
  'sort_dir' => $_GET['sort_dir'] ?? 'asc',
];

$courses   = getCourses($pdo, $filters);
$programs  = array_unique(array_column($courses, 'program'));
$semesters = array_unique(array_column($courses, 'semester'));

// Determine current & next semester (Jan/Mar/Jun/Aug cycle)
$currentSemester = $filters['semester'] ?: 'Jan';
$semesterOrder   = ["Jan", "Mar", "Jun", "Aug"];
$currIndex       = array_search($currentSemester, $semesterOrder);
$nextSemester    = $semesterOrder[($currIndex !== false ? ($currIndex+1) % count($semesterOrder) : 0)];

// Filter courses by semester
$currentSemesterCourses = array_filter($courses, fn($c) => $c['semester'] === $currentSemester);
$nextSemesterCourses    = array_filter($courses, fn($c) => $c['semester'] === $nextSemester);

?>


<div class="page-header">
    <h1>Course Management</h1>
    <p>Manage academic courses and track enrollment across programs</p>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom: 2rem;">
    <div class="card-content">
        <form method="GET" class="filters">
            <input type="hidden" name="page" value="courses">
            <div class="filter-group">
				<label>Search</label>
				<input type="text" name="search" class="form-input" placeholder="Code or name..."
				value="<?= sanitizeHtml($filters['search']) ?>" style="min-width:250px;">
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
                <label>Semester</label>
                <select name="semester" class="form-select">
                    <option value="">All Semesters</option>
                    <?php foreach ($semesters as $semester): ?>
                        <option value="<?= sanitizeHtml($semester) ?>" <?= $filters['semester'] === $semester ? 'selected' : '' ?>>
                            <?= sanitizeHtml($semester) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>
            
            <a href="?page=courses" class="btn btn-secondary">
                <i class="fas fa-times"></i> Clear
            </a>
        </form>
    </div>
</div>

<!-- Course Statistics -->
<div class="metrics-grid" style="margin-bottom: 2rem;">
    <div class="metric-card">
        <div class="metric-icon">
            <i class="fas fa-book"></i>
        </div>
        <div class="metric-value"><?= count($courses) ?></div>
        <div class="metric-label">Total Courses</div>
    </div>
    
    <div class="metric-card success">
        <div class="metric-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="metric-value"><?= count(array_filter($courses, fn($c) => $c['status'] === 'active')) ?></div>
        <div class="metric-label">Active Courses</div>
    </div>
    
    <div class="metric-card">
        <div class="metric-icon">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <div class="metric-value"><?= count($programs) ?></div>
        <div class="metric-label">Programs</div>
    </div>
    
    <div class="metric-card">
        <div class="metric-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="metric-value"><?= array_sum(array_column($courses, 'credits')) ?></div>
        <div class="metric-label">Total Credits</div>
    </div>
</div>

<!-- Current vs Next Semester Cards -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
    
    <!-- Current Semester -->
    <div class="card">
        <div class="card-header">
            <h2>📘 Current Semester (<?= sanitizeHtml($currentSemester) ?>)</h2>
        </div>
        <div class="card-content">
            <?php if (empty($currentSemesterCourses)): ?>
                <p style="color:#64748b;">No courses available for this semester.</p>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach ($currentSemesterCourses as $course): ?>
                        <li style="padding:0.5rem 0; border-bottom:1px solid #e2e8f0;">
                            <strong><?= sanitizeHtml($course['course_code']) ?></strong> - <?= sanitizeHtml($course['name']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Next Semester -->
    <div class="card">
        <div class="card-header">
            <h2>📖 Next Semester (<?= sanitizeHtml($nextSemester) ?>)</h2>
        </div>
        <div class="card-content">
            <?php if (empty($nextSemesterCourses)): ?>
                <p style="color:#64748b;">No courses available for next semester.</p>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach ($nextSemesterCourses as $course): ?>
                        <li style="padding:0.5rem 0; border-bottom:1px solid #e2e8f0;">
                            <strong><?= sanitizeHtml($course['course_code']) ?></strong> - <?= sanitizeHtml($course['name']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php
function sort_link_html_course($col, $label, $filters) {
  $currBy  = $filters['sort_by']  ?? 'course_code';
  $currDir = strtolower($filters['sort_dir'] ?? 'asc');
  $nextDir = ($currBy === $col && $currDir === 'asc') ? 'desc' : 'asc';

  $qs = $_GET; $qs['page']='courses'; $qs['sort_by']=$col; $qs['sort_dir']=$nextDir;
  $url   = '?' . http_build_query($qs);
  $arrow = ($currBy === $col) ? ($currDir === 'asc' ? ' ▲' : ' ▼') : '';

  return '<a class="sort-link" href="'.$url.'">'.$label.$arrow.'</a>';
}
?>

<style>.sort-link{color:inherit;text-decoration:none}.sort-link:hover{text-decoration:underline}</style>

<!-- Courses Table -->
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Academic Courses</h2>
        <div class="gap-2 flex">
            <button class="btn btn-success btn-sm" onclick="showAddCourseModal()">
                <i class="fas fa-plus"></i> Add Course
            </button>
            <a href="?page=data-import" class="btn btn-outline btn-sm">
                <i class="fas fa-upload"></i> Import Courses
            </a>
        </div>
    </div>
    <div class="card-content" style="padding: 0;">
        <?php if (empty($courses)): ?>
            <div style="text-align: center; padding: 3rem; color: #64748b;">
                <i class="fas fa-book-open" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                <h3>No Courses Found</h3>
                <p>Try adjusting your filters or add new courses to get started.</p>
                <button class="btn btn-primary" onclick="showAddCourseModal()">
                    <i class="fas fa-plus"></i> Add First Course
                </button>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="table">
                    <thead>
<tr>
  <th><?= sort_link_html_course('course_code','Course Code', $filters) ?></th>
  <th><?= sort_link_html_course('name','Course Name', $filters) ?></th>
  <th><?= sort_link_html_course('credits','Credits', $filters) ?></th>
  <th><?= sort_link_html_course('program','Program', $filters) ?></th>
  <th><?= sort_link_html_course('semester','Semester', $filters) ?></th>
  <th><?= sort_link_html_course('status','Status', $filters) ?></th>
  <th>Actions</th>
</tr>
</thead>

                    <tbody>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td>
                                    <strong><?= sanitizeHtml($course['course_code']) ?></strong>
                                </td>
                                <td>
                                    <div>
                                        <div style="font-weight: 600;"><?= sanitizeHtml($course['name']) ?></div>
                                        <?php if ($course['description']): ?>
                                            <div style="font-size: 0.8rem; color: #64748b;">
                                                <?= sanitizeHtml(substr($course['description'], 0, 60)) ?><?= strlen($course['description']) > 60 ? '...' : '' ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-weight: 600;"><?= $course['credits'] ?></span>
                                </td>
                                <td><?= sanitizeHtml($course['program']) ?></td>
                                <td><?= sanitizeHtml($course['semester']) ?></td>
                                <td>
                                    <span class="badge <?= getStatusBadgeClass($course['status']) ?>">
                                        <?= ucfirst($course['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    
                                        <button class="btn btn-outline btn-sm" onclick="editCourse(<?= $course['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
										<button class="btn btn-outline btn-sm" onclick="deleteCourse(<?= (int)$course['id'] ?>)" title="Delete">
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

<!-- Add Course Modal -->
<div id="addCourseModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add New Course</h3>
            <button class="modal-close" onclick="hideAddCourseModal()">&times;</button>
        </div>
        <form id="addCourseForm" onsubmit="addCourse(event)">
            <div class="modal-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Course Code</label>
                        <input type="text" name="course_code" class="form-input" required placeholder="CS101">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Credits</label>
                        <input type="number" name="credits" class="form-input" required min="1" max="6" value="3">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Course Name</label>
                    <input type="text" name="name" class="form-input" required placeholder="Introduction to Computer Science">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Program</label>
                        <select name="program" class="form-select" required>
                            <option value="">Select Program</option>
                            <option value="Computer Science">Computer Science</option>
                            <option value="Software Engineering">Software Engineering</option>
                            <option value="Data Science">Data Science</option>
                            <option value="Information Technology">Information Technology</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="">Select Semester</option>
                            <option value="Jan">Jan</option>
                            <option value="Mar">Mar</option>
                            <option value="Jun">Jun</option>
                            <option value="Aug">Aug</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-textarea" rows="3" placeholder="Course description and objectives..."></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideAddCourseModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Course</button>
            </div>
        </form>
    </div>
</div>
<!-- Edit Course Modal -->
<div id="editCourseModal" class="modal" style="display:none;">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Edit Course</h3>
      <button class="modal-close" onclick="hideEditCourseModal()">&times;</button>
    </div>
    <form id="editCourseForm" onsubmit="updateCourse(event)">
      <input type="hidden" name="id" id="edit-course-id">
      <div class="modal-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
          <div class="form-group">
            <label class="form-label">Course Code</label>
            <input type="text" id="edit-course-code" name="course_code" class="form-input" required>
          </div>
          <div class="form-group">
            <label class="form-label">Credits</label>
            <input type="number" id="edit-credits" name="credits" class="form-input" min="1" max="6" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Course Name</label>
          <input type="text" id="edit-name" name="name" class="form-input" required>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
          <div class="form-group">
            <label class="form-label">Program</label>
            <input type="text" id="edit-program" name="program" class="form-input" required>
          </div>
          <div class="form-group">
            <label class="form-label">Semester</label>
            <select id="edit-semester" name="semester" class="form-select" required>
              <option value="">Select Semester</option>
              <option value="Jan">Jan</option>
              <option value="Mar">Mar</option>
              <option value="Aug">Aug</option>
			  <option value="Jun">Jun</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea id="edit-description" name="description" class="form-textarea" rows="3"></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select id="edit-status" name="status" class="form-select" required>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="archived">Archived</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="hideEditCourseModal()">Cancel</button>
        <button type="submit" class="btn btn-primary">Update</button>
      </div>
    </form>
  </div>
</div>

<style>
#addCourseModal, #editCourseModal{
  position: fixed !important;
  top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important;
  display: none;              /* shown via JS */
  align-items: center;
  justify-content: center;
  background: rgba(0,0,0,.5);
  z-index: 9999;              /* above header/sidebar/table */
}
#addCourseModal .modal-content,
#editCourseModal .modal-content{
  background: #fff;
  width: min(600px, 92vw);
  max-height: 90vh;
  overflow: auto;
  border-radius: .5rem;
  box-shadow: 0 20px 40px rgba(0,0,0,.2);
}
#addCourseModal .modal-header, #addCourseModal .modal-footer,
#editCourseModal .modal-header, #editCourseModal .modal-footer{
  padding: 1rem 1.25rem;
  display: flex; align-items: center; justify-content: space-between;
  border-bottom: 1px solid #e2e8f0;
}
#addCourseModal .modal-footer, #editCourseModal .modal-footer{
  border-top: 1px solid #e2e8f0; border-bottom: 0; justify-content: flex-end; gap: .5rem;
}
#addCourseModal .modal-body, #editCourseModal .modal-body{ padding: 1rem 1.25rem; }
.modal-close{ background: none; border: 0; font-size: 1.5rem; cursor: pointer; color: #64748b; }
</style>


<script>
const ROOT_PATH = "<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') ?>";
const BASE_URL  = window.location.origin + ROOT_PATH;
const INDEX_API = BASE_URL + "/index.php";

const ADD_COURSE_API    = INDEX_API + "?api=add_course";
const GET_COURSE_API    = INDEX_API + "?api=get_course";
const UPDATE_COURSE_API = INDEX_API + "?api=update_course";
const DELETE_COURSE_API = INDEX_API + "?api=delete_course";

function showAddCourseModal(){
  document.body.style.overflow = 'hidden';
  document.getElementById('addCourseModal').style.display = 'flex';
}
function hideAddCourseModal(){
  document.getElementById('addCourseModal').style.display = 'none';
  document.body.style.overflow = '';
  document.getElementById('addCourseForm').reset();
}

function addCourse(e){
  e.preventDefault();
  const fd = new FormData(e.target);
  fetch(ADD_COURSE_API, { method:'POST', body: fd })
    .then(r=>r.text()).then(t=>{ let d; try{d=JSON.parse(t)}catch{throw new Error(t)}
      if(!d.success) throw new Error(d.message||'Unknown error');
      hideAddCourseModal(); location.reload();
    }).catch(err=>alert('Error adding course:\n'+err.message));
}

function showEditCourseModal(course){
  document.body.style.overflow = 'hidden';
  document.getElementById('editCourseModal').style.display = 'flex';
  document.getElementById('edit-course-id').value   = course.id;
  document.getElementById('edit-course-code').value = course.course_code || '';
  document.getElementById('edit-name').value        = course.name || '';
  document.getElementById('edit-credits').value     = course.credits ?? 3;
  document.getElementById('edit-program').value     = course.program || '';
  document.getElementById('edit-semester').value    = course.semester || '';
  document.getElementById('edit-description').value = course.description || '';
  document.getElementById('edit-status').value      = course.status || 'active';
}
function hideEditCourseModal(){
  document.getElementById('editCourseModal').style.display = 'none';
  document.body.style.overflow = '';
}
function editCourse(id){
  fetch(GET_COURSE_API + "&id=" + encodeURIComponent(id))
    .then(r=>r.text()).then(t=>{ let c; try{c=JSON.parse(t)}catch{throw new Error(t)}
      if(!c){ alert('Course not found'); return; }
      showEditCourseModal(c);
    }).catch(err=>alert('Error fetching course:\n'+err.message));
}

function updateCourse(e){
  e.preventDefault();
  const fd = new FormData(e.target);
  fetch(UPDATE_COURSE_API, { method:'POST', body: fd })
    .then(r=>r.text()).then(t=>{ let d; try{d=JSON.parse(t)}catch{throw new Error(t)}
      if(!d.success) throw new Error(d.message||'Unknown error');
      hideEditCourseModal(); location.reload();
    }).catch(err=>alert('Error updating course:\n'+err.message));
}

function deleteCourse(id){
  if(!confirm('Delete this course? This cannot be undone.')) return;
  const body = new URLSearchParams({ id: String(id) });
  fetch(DELETE_COURSE_API, { method:'POST', body })
    .then(r=>r.text()).then(t=>{ let d; try{d=JSON.parse(t)}catch{throw new Error(t)}
      if(!d.success) throw new Error(d.message||'Unknown error');
      location.reload();
    }).catch(err=>alert('Error deleting course:\n'+err.message));
}

function viewCourse(id){
  // Optional: route to a course details page later
  alert('Course details view to be implemented');
}
function manageCourseEnrollments(id){
  alert('Enrollment management to be implemented');
}

(function () {
  ['addCourseModal', 'editCourseModal'].forEach(id => {
    const el = document.getElementById(id);
    if (el && el.parentNode !== document.body) document.body.appendChild(el);
  });
})();

</script>
