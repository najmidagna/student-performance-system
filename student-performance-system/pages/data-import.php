<?php
$importResults = null;

if ($_POST && isset($_POST['import_type'])) {
    $importType = $_POST['import_type'];
    $csvData = $_POST['csv_data'] ?? '';
    
    if (!empty($csvData)) {
        if ($importType === 'students') {
            $importResults = importStudentData($pdo, $csvData);
        } elseif ($importType === 'courses') {
            $importResults = importCourseData($pdo, $csvData);
        }
    }
}
?>

<div class="page-header">
    <h1>Data Import & Management</h1>
    <p>Import student and course data from Excel/CSV files into your system</p>
</div>

<!-- Instructions -->
<div class="alert alert-info" style="margin-bottom: 2rem;">
    <div style="display: flex; align-items: start; gap: 0.75rem;">
        <i class="fas fa-info-circle"></i>
        <div>
            <strong>How to import your Excel data:</strong>
            <ol style="margin: 0.5rem 0 0 1rem; padding-left: 1rem;">
                <li>Open your Excel file and save it as CSV format</li>
                <li>Download our CSV template to see the required column format</li>
                <li>Upload your CSV file or paste the data below</li>
                <li>Review and import your data</li>
            </ol>
        </div>
    </div>
</div>

<!-- Import Results -->
<?php if ($importResults): ?>
    <div class="alert alert-success" style="margin-bottom: 2rem;">
        <div style="display: flex; align-items: start; gap: 0.75rem;">
            <i class="fas fa-check-circle"></i>
            <div>
                <strong>Import Results:</strong>
                <p style="margin: 0.5rem 0;">Successfully imported <?= $importResults['imported'] ?> records.</p>
                <?php if (!empty($importResults['errors'])): ?>
                    <details style="margin-top: 0.5rem;">
                        <summary style="cursor: pointer; color: #f59e0b;">
                            <?= count($importResults['errors']) ?> errors occurred:
                        </summary>
                        <ul style="margin: 0.5rem 0 0 1rem; padding-left: 1rem;">
                            <?php foreach (array_slice($importResults['errors'], 0, 5) as $error): ?>
                                <li style="font-size: 0.875rem; color: #dc2626;"><?= sanitizeHtml($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Import Tabs -->
<div class="card">
    <div class="card-content" style="padding: 0;">
        <!-- Tab Navigation -->
        <div style="display: flex; border-bottom: 1px solid #e2e8f0;">
            <button class="tab-button active" onclick="switchTab('students')" id="studentsTab">
                <i class="fas fa-users"></i> Student Data
            </button>
            <button class="tab-button" onclick="switchTab('courses')" id="coursesTab">
                <i class="fas fa-book"></i> Course Data
            </button>
        </div>
        
        <!-- Students Tab -->
        <div id="studentsTabContent" class="tab-content">
            <div style="padding: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h3 style="margin: 0;">Import Student Data</h3>
                    <a href="templates/student_template.csv" class="btn btn-outline" download>
                        <i class="fas fa-download"></i> Download Template
                    </a>
                </div>
                
                <form method="POST" id="studentImportForm">
                    <input type="hidden" name="import_type" value="students">
                    
                    <!-- File Upload -->
                    <div class="form-group">
                        <label class="form-label">Upload CSV File</label>
                        <div class="file-upload" id="studentFileUpload">
                            <input type="file" id="studentFile" accept=".csv" onchange="handleFileUpload(this, 'studentCsvData')" style="display: none;">
                            <div onclick="document.getElementById('studentFile').click();" style="cursor: pointer;">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: #64748b; margin-bottom: 1rem;"></i>
                                <p>Click to upload CSV file or drag and drop</p>
                                <p style="font-size: 0.875rem; color: #64748b;">Supports: CSV files only</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- CSV Data Input -->
                    <div class="form-group">
                        <label class="form-label">Or Paste CSV Data</label>
                        <textarea name="csv_data" id="studentCsvData" class="form-textarea" rows="8" 
                                  placeholder="Student ID,Name,Email,Program,Status,CGPA,Total Credits,Completed Credits,Year,Semester&#10;STU2024001,John Doe,john@example.com,Computer Science,active,3.75,120,90,2024,Fall"></textarea>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div id="studentRowCount" style="font-size: 0.875rem; color: #64748b;"></div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Import Students
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Courses Tab -->
        <div id="coursesTabContent" class="tab-content" style="display: none;">
            <div style="padding: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h3 style="margin: 0;">Import Course Data</h3>
                    <a href="templates/course_template.csv" class="btn btn-outline" download>
                        <i class="fas fa-download"></i> Download Template
                    </a>
                </div>
                
                <form method="POST" id="courseImportForm">
                    <input type="hidden" name="import_type" value="courses">
                    
                    <!-- File Upload -->
                    <div class="form-group">
                        <label class="form-label">Upload CSV File</label>
                        <div class="file-upload" id="courseFileUpload">
                            <input type="file" id="courseFile" accept=".csv" onchange="handleFileUpload(this, 'courseCsvData')" style="display: none;">
                            <div onclick="document.getElementById('courseFile').click();" style="cursor: pointer;">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: #64748b; margin-bottom: 1rem;"></i>
                                <p>Click to upload CSV file or drag and drop</p>
                                <p style="font-size: 0.875rem; color: #64748b;">Supports: CSV files only</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- CSV Data Input -->
                    <div class="form-group">
                        <label class="form-label">Or Paste CSV Data</label>
                        <textarea name="csv_data" id="courseCsvData" class="form-textarea" rows="8" 
                                  placeholder="Course Code,Course Name,Credits,Program,Semester,Status&#10;CS101,Introduction to Computer Science,3,Computer Science,Fall,active"></textarea>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div id="courseRowCount" style="font-size: 0.875rem; color: #64748b;"></div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Import Courses
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Excel Conversion Help -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2><i class="fas fa-question-circle"></i> Excel to CSV Conversion Help</h2>
    </div>
    <div class="card-content">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div>
                <h4>To convert your Excel file to CSV:</h4>
                <ol style="padding-left: 1.5rem;">
                    <li>Open your Excel file</li>
                    <li>Click "File" → "Save As"</li>
                    <li>Choose "CSV (Comma delimited)" format</li>
                    <li>Save the file</li>
                    <li>Upload the CSV file here or copy-paste the content</li>
                </ol>
            </div>
            
            <div>
                <h4>Required columns:</h4>
                <div style="margin-bottom: 1rem;">
                    <strong>For students:</strong>
                    <p style="font-size: 0.875rem; color: #64748b; margin: 0.25rem 0;">
                        Student ID, Name, Email, Program, Status, CGPA, Total Credits, Completed Credits, Year, Semester
                    </p>
                </div>
                
                <div>
                    <strong>For courses:</strong>
                    <p style="font-size: 0.875rem; color: #64748b; margin: 0.25rem 0;">
                        Course Code, Course Name, Credits, Program, Semester, Status
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.tab-button {
    background: none;
    border: none;
    padding: 1rem 2rem;
    cursor: pointer;
    border-bottom: 3px solid transparent;
    font-weight: 500;
    color: #64748b;
    transition: all 0.2s;
}

.tab-button.active {
    color: #3b82f6;
    border-bottom-color: #3b82f6;
}

.tab-button:hover {
    background: #f8fafc;
    color: #3b82f6;
}

.tab-content {
    min-height: 400px;
}

.file-upload.dragover {
    border-color: #3b82f6;
    background: #eff6ff;
}
</style>

<script>
function switchTab(tabName) {
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(content => {
        content.style.display = 'none';
    });
    
    // Remove active class from all tabs
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active');
    });
    
    // Show selected tab content
    document.getElementById(tabName + 'TabContent').style.display = 'block';
    document.getElementById(tabName + 'Tab').classList.add('active');
}

function handleFileUpload(input, textareaId) {
    const file = input.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById(textareaId).value = e.target.result;
        updateRowCount(textareaId);
    };
    reader.readAsText(file);
}

function updateRowCount(textareaId) {
    const textarea = document.getElementById(textareaId);
    const lines = textarea.value.trim().split('\n').filter(line => line.trim() !== '');
    const rowCount = Math.max(0, lines.length - 1); // Subtract 1 for header
    
    const countElement = textareaId.includes('student') ? 
        document.getElementById('studentRowCount') : 
        document.getElementById('courseRowCount');
    
    if (rowCount > 0) {
        countElement.textContent = `${rowCount} rows ready for import`;
    } else {
        countElement.textContent = '';
    }
}

// Add event listeners for text areas
document.getElementById('studentCsvData').addEventListener('input', function() {
    updateRowCount('studentCsvData');
});

document.getElementById('courseCsvData').addEventListener('input', function() {
    updateRowCount('courseCsvData');
});

// Drag and drop functionality
['studentFileUpload', 'courseFileUpload'].forEach(id => {
    const element = document.getElementById(id);
    
    element.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });
    
    element.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
    });
    
    element.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            const fileInput = this.querySelector('input[type="file"]');
            fileInput.files = files;
            
            const textareaId = id.includes('student') ? 'studentCsvData' : 'courseCsvData';
            handleFileUpload(fileInput, textareaId);
        }
    });
});
</script>