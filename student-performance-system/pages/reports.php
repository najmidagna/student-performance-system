<?php
$reportType = $_GET['report'] ?? 'overview';
$programFilter = $_GET['program'] ?? '';
$students = getStudents($pdo, ['program' => $programFilter]);
$metrics  = getDashboardMetrics($pdo);

// Generate report data based on type
$reportData = [];
switch ($reportType) {
    case 'academic':
        $reportData = generateAcademicReport($pdo, $programFilter);
        break;
    case 'at-risk':
        $reportData = generateAtRiskReport($pdo, $programFilter);
        break;
    case 'performance':
        $reportData = generatePerformanceReport($pdo, $programFilter);
        break;
    default:
        $reportData = generateOverviewReport($pdo, $programFilter);
}

// ----------------- REPORT GENERATORS -----------------
function generateOverviewReport($pdo, $program = '') {
    $sql = "SELECT 
                COUNT(*) as total_students,
                AVG(cgpa) as avg_cgpa,
                COUNT(CASE WHEN cgpa >= 3.75 THEN 1 END) as honors_students,
                COUNT(CASE WHEN cgpa < 2.5 THEN 1 END) as at_risk_students,
                COUNT(CASE WHEN status = 'probation' THEN 1 END) as probation_students
            FROM students WHERE 1=1";
    if ($program) {
        $sql .= " AND program = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$program]);
    } else {
        $stmt = $pdo->query($sql);
    }
    return $stmt->fetch();
}

function generateAcademicReport($pdo, $program = '') {
    $sql = "SELECT s.*, 
                   AVG(gs.grade_point) as avg_grade,
                   COUNT(e.id) as total_courses
            FROM students s 
            LEFT JOIN enrollments e ON s.id = e.student_id 
            LEFT JOIN grades_scale gs ON e.grade = gs.grade
            WHERE 1=1";
    
    if ($program) {
        $sql .= " AND s.program = ?";
        $stmt = $pdo->prepare($sql . " GROUP BY s.id ORDER BY s.cgpa DESC");
        $stmt->execute([$program]);
    } else {
        $stmt = $pdo->prepare($sql . " GROUP BY s.id ORDER BY s.cgpa DESC");
        $stmt->execute();
    }

    return $stmt->fetchAll();
}


function generateAtRiskReport($pdo, $program = '') {
    $sql = "SELECT * FROM students WHERE (cgpa < 2.5 OR status = 'probation')";
    if ($program) {
        $sql .= " AND program = ?";
        $stmt = $pdo->prepare($sql . " ORDER BY cgpa ASC");
        $stmt->execute([$program]);
    } else {
        $stmt = $pdo->prepare($sql . " ORDER BY cgpa ASC");
        $stmt->execute();
    }
    return $stmt->fetchAll();
}

function generatePerformanceReport($pdo, $program = '') {
    $sql = "SELECT program, 
                   COUNT(*) as student_count,
                   AVG(cgpa) as avg_cgpa,
                   MAX(cgpa) as max_cgpa,
                   MIN(cgpa) as min_cgpa
            FROM students WHERE cgpa IS NOT NULL";
    if ($program) {
        $sql .= " AND program = ? GROUP BY program";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$program]);
    } else {
        $stmt = $pdo->prepare($sql . " GROUP BY program ORDER BY avg_cgpa DESC");
        $stmt->execute();
    }
    return $stmt->fetchAll();
}
?>

<div class="page-header">
    <h1>Reports & Analytics</h1>
    <p>Comprehensive academic reports and performance analytics</p>
</div>

<!-- Report Controls -->
<div class="card" style="margin-bottom: 2rem;">
    <div class="card-content">
        <form method="GET" class="filters" style="display:flex; gap:1rem; flex-wrap:wrap; align-items:flex-end;">
            <input type="hidden" name="page" value="reports">
            
            <div class="filter-group" style="min-width:240px;">
                <label>Report Type</label>
                <select name="report" class="form-select" onchange="this.form.submit()">
                    <option value="overview"   <?= $reportType === 'overview'   ? 'selected' : '' ?>>Overview Report</option>
                    <option value="academic"   <?= $reportType === 'academic'   ? 'selected' : '' ?>>Academic Performance</option>
                    <option value="at-risk"    <?= $reportType === 'at-risk'    ? 'selected' : '' ?>>At-Risk Students</option>
                    <option value="performance"<?= $reportType === 'performance'? 'selected' : '' ?>>Program Performance</option>
                </select>
            </div>
            
            <div class="filter-group" style="min-width:240px;">
                <label>Program Filter</label>
                <select name="program" class="form-select" onchange="this.form.submit()">
                    <option value="">All Programs</option>
                    <option value="UEIS" <?= $programFilter === 'UEIS' ? 'selected' : '' ?>>UEIS</option>
                </select>
            </div>
            
            <div style="display:flex; align-items:end; gap:0.5rem; margin-left:auto;">
                <button type="button" class="btn btn-primary" onclick="exportReport()">
                    <i class="fas fa-download"></i> Export CSV
                </button>
                <button type="button" class="btn btn-outline" onclick="printReport()">
                    <i class="fas fa-print"></i> Print
                </button>
                <button type="button" class="btn btn-outline" onclick="emailReport()">
                    <i class="fas fa-envelope"></i> Email
                </button>
            </div>
        </form>
    </div>
</div>

<!-- QUICK VIEWS: Overview / Performance / Analytics / Advanced / Insights -->
<div class="card" style="margin-bottom:2rem;">
    <div class="card-header" style="display:flex; flex-wrap:wrap; gap:0.5rem;">
        <button class="btn btn-outline" data-tab="qv-overview"  onclick="showQVTab('qv-overview')">Overview</button>
        <button class="btn btn-outline" data-tab="qv-performance"onclick="showQVTab('qv-performance')">Performance</button>
        <button class="btn btn-outline" data-tab="qv-analytics"  onclick="showQVTab('qv-analytics')">Analytics</button>
        <button class="btn btn-outline" data-tab="qv-advanced"   onclick="showQVTab('qv-advanced')">Advanced</button>
        <button class="btn btn-outline" data-tab="qv-insights"   onclick="showQVTab('qv-insights')">Insights</button>
    </div>
    <div class="card-content">
        <!-- Overview charts -->
        <div id="qv-overview" class="qv-tab">
            <div class="chart-grid">
                <div class="chart-box"><canvas id="qvOverview1"></canvas></div>
                <div class="chart-box"><canvas id="qvOverview2"></canvas></div>
                <div class="chart-box"><canvas id="qvOverview3"></canvas></div>
            </div>
        </div>
        <!-- Performance charts -->
        <div id="qv-performance" class="qv-tab" style="display:none;">
            <div class="chart-grid">
                <div class="chart-box"><canvas id="qvPerformance1"></canvas></div>
                <div class="chart-box"><canvas id="qvPerformance2"></canvas></div>
                <div class="chart-box"><canvas id="qvPerformance3"></canvas></div>
            </div>
        </div>
        <!-- Analytics charts -->
        <div id="qv-analytics" class="qv-tab" style="display:none;">
            <div class="chart-grid">
                <div class="chart-box"><canvas id="qvAnalytics1"></canvas></div>
                <div class="chart-box"><canvas id="qvAnalytics2"></canvas></div>
            </div>
        </div>
        <!-- Advanced charts -->
        <div id="qv-advanced" class="qv-tab" style="display:none;">
            <div class="chart-grid">
                <div class="chart-box"><canvas id="qvAdvanced1"></canvas></div>
                <div class="chart-box"><canvas id="qvAdvanced2"></canvas></div>
            </div>
        </div>
        <!-- Insights charts -->
        <div id="qv-insights" class="qv-tab" style="display:none;">
            <div class="chart-grid">
                <div class="chart-box"><canvas id="qvInsights1"></canvas></div>
                <div class="chart-box"><canvas id="qvInsights2"></canvas></div>
            </div>
        </div>
    </div>
</div>

<!-- Report Content (kept from your code) -->
<div id="reportContent">
    <?php if ($reportType === 'overview'): ?>
        <!-- Overview Report -->
        <div class="card">
            <div class="card-header">
                <h2>Academic Overview Report</h2>
                <small style="color: #64748b;">Generated on <?= date('F j, Y g:i A') ?></small>
            </div>
            <div class="card-content">
                <div class="metrics-grid" style="margin-bottom: 2rem;">
                    <div class="metric-card">
                        <div class="metric-icon"><i class="fas fa-users"></i></div>
                        <div class="metric-value"><?= $reportData['total_students'] ?? 0 ?></div>
                        <div class="metric-label">Total Students</div>
                    </div>
                    <div class="metric-card success">
                        <div class="metric-icon"><i class="fas fa-chart-line"></i></div>
                        <div class="metric-value"><?= number_format($reportData['avg_cgpa'] ?? 0, 2) ?></div>
                        <div class="metric-label">Average CGPA</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon"><i class="fas fa-award"></i></div>
                        <div class="metric-value"><?= $reportData['honors_students'] ?? 0 ?></div>
                        <div class="metric-label">Honors Students</div>
                    </div>
                    <div class="metric-card warning">
                        <div class="metric-icon"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="metric-value"><?= $reportData['at_risk_students'] ?? 0 ?></div>
                        <div class="metric-label">At-Risk Students</div>
                    </div>
                </div>

                <!-- Extra Overview charts inside the report block (optional) -->
                <div class="chart-grid">
                    <div class="chart-box"><canvas id="repOverview1"></canvas></div>
                    <div class="chart-box"><canvas id="repOverview2"></canvas></div>
                </div>
            </div>
        </div>
        
    <?php elseif ($reportType === 'academic'): ?>
        <!-- Academic Performance Report -->
        <div class="card">
            <div class="card-header">
                <h2>Academic Performance Report</h2>
                <small style="color: #64748b;"><?= count($reportData) ?> students included</small>
            </div>
            <div class="card-content" style="padding: 0;">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Program</th>
                                <th>CGPA</th>
                                <th>Completed Credits</th>
                                <th>Status</th>
                                <th>Performance Level</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData as $student): ?>
                                <tr>
                                    <td><?= sanitizeHtml($student['student_id']) ?></td>
                                    <td><?= sanitizeHtml($student['name']) ?></td>
                                    <td><?= sanitizeHtml($student['program']) ?></td>
                                    <td>
                                        <span style="font-weight: 600; color: <?= $student['cgpa'] >= 3.5 ? '#10b981' : ($student['cgpa'] < 2.5 ? '#ef4444' : '#6b7280') ?>;">
                                            <?= $student['cgpa'] ?: 'N/A' ?>
                                        </span>
                                    </td>
                                    <td><?= $student['completed_credits'] ?>/<?= $student['total_credits'] ?></td>
                                    <td>
                                        <span class="badge <?= getStatusBadgeClass($student['status']) ?>">
                                            <?= ucfirst($student['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $level = $student['cgpa'] >= 3.75 ? 'Excellent' : 
                                                 ($student['cgpa'] >= 3.0 ? 'Good' : 
                                                 ($student['cgpa'] >= 2.5 ? 'Satisfactory' : 'Needs Improvement'));
                                        $levelClass = $student['cgpa'] >= 3.75 ? 'badge-success' : 
                                                      ($student['cgpa'] >= 3.0 ? 'badge-info' : 
                                                      ($student['cgpa'] >= 2.5 ? 'badge-warning' : 'badge-danger'));
                                        ?>
                                        <span class="badge <?= $levelClass ?>"><?= $level ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Academic charts -->
                <div class="card" style="margin:1rem;">
                    <div class="card-header"><h3>Academic Insights</h3></div>
                    <div class="card-content">
                        <div class="chart-grid">
                            <div class="chart-box"><canvas id="repAcademic1"></canvas></div>
                            <div class="chart-box"><canvas id="repAcademic2"></canvas></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    <?php elseif ($reportType === 'at-risk'): ?>
        <!-- At-Risk Students Report -->
        <div class="card">
            <div class="card-header">
                <h2>At-Risk Students Report</h2>
                <small style="color: #dc2626;">Urgent attention required for <?= count($reportData) ?> students</small>
            </div>
            <div class="card-content">
                <?php if (empty($reportData)): ?>
                    <div style="text-align: center; padding: 3rem; color: #10b981;">
                        <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <h3>Great News!</h3>
                        <p>No students are currently at risk in the selected program.</p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning" style="margin-bottom: 2rem;">
                        <div style="display: flex; align-items: start; gap: 0.75rem;">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <strong>Action Required:</strong>
                                <p style="margin: 0.5rem 0;">The following students require immediate academic intervention. Consider scheduling counseling sessions or implementing support programs.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: grid; gap: 1rem;">
                        <?php foreach ($reportData as $student): ?>
                            <div style="padding: 1.5rem; border: 1px solid #fed7d7; border-radius: 0.5rem; background: #fef2f2;">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                                    <div>
                                        <h4 style="margin: 0; color: #991b1b;"><?= sanitizeHtml($student['name']) ?></h4>
                                        <p style="margin: 0.25rem 0; color: #64748b;"><?= sanitizeHtml($student['student_id']) ?> • <?= sanitizeHtml($student['program']) ?></p>
                                    </div>
                                    <span class="badge badge-danger">High Priority</span>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
                                    <div>
                                        <span style="font-size: 0.875rem; color: #64748b;">Current CGPA</span>
                                        <div style="font-weight: 600; color: #dc2626;"><?= $student['cgpa'] ?: 'N/A' ?></div>
                                    </div>
                                    <div>
                                        <span style="font-size: 0.875rem; color: #64748b;">Status</span>
                                        <div><?= ucfirst($student['status']) ?></div>
                                    </div>
                                    <div>
                                        <span style="font-size: 0.875rem; color: #64748b;">Progress</span>
                                        <div>90%</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <a href="?page=collaboration&student_id=<?= $student['id'] ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-user-edit"></i> Intervene
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- At-Risk charts -->
                    <div class="card" style="margin-top:2rem;">
                        <div class="card-header"><h3>At-Risk Distribution</h3></div>
                        <div class="card-content">
                            <div class="chart-grid">
                                <div class="chart-box"><canvas id="repRisk1"></canvas></div>
                                <div class="chart-box"><canvas id="repRisk2"></canvas></div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($reportType === 'performance'): ?>
        <!-- Program Performance Report -->
        <div class="card">
            <div class="card-header">
                <h2>Program Performance Comparison</h2>
                <small style="color: #64748b;">Comparative analysis across academic programs</small>
            </div>
            <div class="card-content">
                <div style="display: grid; gap: 1.5rem;">
                    <?php foreach ($reportData as $program): ?>
                        <div style="padding: 1.5rem; border: 1px solid #e2e8f0; border-radius: 0.5rem; background: white;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                <h4 style="margin: 0;"><?= sanitizeHtml($program['program']) ?></h4>
                                <span style="font-size: 0.875rem; color: #64748b;"><?= $program['student_count'] ?> students</span>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 1rem;">
                                <div style="text-align: center;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #3b82f6;"><?= number_format($program['avg_cgpa'], 2) ?></div>
                                    <div style="font-size: 0.875rem; color: #64748b;">Average CGPA</div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #10b981;"><?= number_format($program['max_cgpa'], 2) ?></div>
                                    <div style="font-size: 0.875rem; color: #64748b;">Highest CGPA</div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #f59e0b;"><?= number_format($program['min_cgpa'], 2) ?></div>
                                    <div style="font-size: 0.875rem; color: #64748b;">Lowest CGPA</div>
                                </div>
                                <div style="text-align: center;">
                                    <?php $performance = $program['avg_cgpa'] >= 3.5 ? 'Excellent' : ($program['avg_cgpa'] >= 3.0 ? 'Good' : 'Needs Improvement'); ?>
                                    <div style="font-size: 1rem; font-weight: bold;"><?= $performance ?></div>
                                    <div style="font-size: 0.875rem; color: #64748b;">Overall Rating</div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Performance charts -->
                <div class="card" style="margin-top:2rem;">
                    <div class="card-header"><h3>Program Performance Analytics</h3></div>
                    <div class="card-content">
                        <div class="chart-grid">
                            <div class="chart-box"><canvas id="repPerf1"></canvas></div>
                            <div class="chart-box"><canvas id="repPerf2"></canvas></div>
                            <div class="chart-box"><canvas id="repPerf3"></canvas></div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Minimal styling helpers for neat layout -->
<style>
.chart-grid {
    display:grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap:1rem;
}
.chart-box {
    background:#f8fafc;
    border:1px solid #e5e7eb;
    border-radius:.5rem;
    padding:1rem;
    height:320px;
    display:flex;
    align-items:center;
}
.chart-box canvas { width:100% !important; height:100% !important; }
.metric-card { background:#fff; border:1px solid #e5e7eb; border-radius:.5rem; padding:1rem; }
.metrics-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:1rem; }
.qv-tab .chart-box { height:320px; }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// ===== Quick Views (buttons) =====
const qvInitState = {
    'qv-overview': false,
    'qv-performance': false,
    'qv-analytics': false,
    'qv-advanced': false,
    'qv-insights': false
};

function showQVTab(id) {
    document.querySelectorAll('.qv-tab').forEach(el => el.style.display = 'none');
    document.getElementById(id).style.display = 'block';
    document.querySelectorAll('[data-tab]').forEach(b => b.classList.remove('btn-active'));
    document.querySelector(`[data-tab="${id}"]`)?.classList.add('btn-active');

    if (!qvInitState[id]) {
        initQVCharts(id);
        qvInitState[id] = true;
    }
}

// Initialize Overview tab by default
document.addEventListener('DOMContentLoaded', () => {
    showQVTab('qv-overview');
    initReportChartsOnLoad(); // initialize charts inside the selected report section
});

// ====== Quick Views Charts (initialized on first open) ======
function initQVCharts(id) {
    const make = (el, cfg) => { const c=document.getElementById(el); if (c) new Chart(c, cfg); };

    if (id === 'qv-overview') {
        make('qvOverview1', { type:'line', data:{ labels:["Jan","Feb","Mar","Apr","May"], datasets:[{label:"Avg CGPA", data:[3.0,3.1,3.2,3.35,3.4], borderColor:"#3b82f6", backgroundColor:"rgba(59,130,246,.15)", tension:.3 }]}, options:{responsive:true, maintainAspectRatio:false}});
        make('qvOverview2', { type:'bar', data:{ labels:["Honors","At-Risk","Probation"], datasets:[{label:"Students", data:[12,5,3], backgroundColor:["#10b981","#f59e0b","#ef4444"]}]}, options:{responsive:true, maintainAspectRatio:false}});
        make('qvOverview3', { type:'pie', data:{ labels:["UEIS"], datasets:[{data:[100], backgroundColor:["#6366f1"]}]}, options:{responsive:true, maintainAspectRatio:false}});
    }

    if (id === 'qv-performance') {
        make('qvPerformance1', { type:'bar', data:{ labels:["UEIS"], datasets:[{label:"Avg CGPA", data:[3.35], backgroundColor:"#6366f1"}]}, options:{responsive:true, maintainAspectRatio:false}});
        make('qvPerformance2', { type:'line', data:{ labels:["2021","2022","2023","2024"], datasets:[{label:"Trend", data:[3.1,3.2,3.25,3.35], borderColor:"#10b981", tension:.3}]}, options:{responsive:true, maintainAspectRatio:false}});
        make('qvPerformance3', { type:'doughnut', data:{ labels:["Excellent","Good","Needs Improvement"], datasets:[{data:[40,45,15], backgroundColor:["#10b981","#3b82f6","#f59e0b"]}]}, options:{responsive:true, maintainAspectRatio:false}});
    }

    if (id === 'qv-analytics') {
        make('qvAnalytics1', { type:'radar', data:{ labels:["Math","Programming","AI","DB","Stats"], datasets:[{label:"Skills", data:[80,90,75,85,70], backgroundColor:"rgba(59,130,246,.15)", borderColor:"#3b82f6"}]}, options:{responsive:true, maintainAspectRatio:false}});
        make('qvAnalytics2', { type:'bar', data:{ labels:["A","B","C","D","F"], datasets:[{label:"Grade Distribution", data:[50,30,20,8,2], backgroundColor:"#94a3b8"}]}, options:{responsive:true, maintainAspectRatio:false}});
    }

    if (id === 'qv-advanced') {
        make('qvAdvanced1', { type:'polarArea', data:{ labels:["High","Medium","Low"], datasets:[{data:[42,38,20], backgroundColor:["#22c55e","#3b82f6","#ef4444"]}]}, options:{responsive:true, maintainAspectRatio:false}});
        make('qvAdvanced2', { type:'scatter', data:{ datasets:[{label:"CGPA vs Credits", data:[{x:30,y:2.8},{x:60,y:3.2},{x:90,y:3.5},{x:110,y:3.6}], backgroundColor:"#6366f1"}]}, options:{responsive:true, maintainAspectRatio:false, scales:{x:{title:{display:true,text:'Credits'}}, y:{min:0,max:4,title:{display:true,text:'CGPA'}}}}});
    }

    if (id === 'qv-insights') {
        make('qvInsights1', { type:'line', data:{ labels:["Sem1","Sem2","Sem3","Sem4"], datasets:[{label:"Progression", data:[2.6,3.0,3.3,3.55], borderColor:"#f59e0b", tension:.3}]}, options:{responsive:true, maintainAspectRatio:false}});
        make('qvInsights2', { type:'bar', data:{ labels:["Probation","Normal","Honors"], datasets:[{label:"Students", data:[5,100,20], backgroundColor:["#ef4444","#3b82f6","#10b981"]}]}, options:{responsive:true, maintainAspectRatio:false}});
    }
}

// ====== Report section charts (inside the PHP-rendered report blocks) ======
function initReportChartsOnLoad() {
    const make = (el, cfg) => { const c=document.getElementById(el); if (c) new Chart(c, cfg); };

    // Overview report extra charts
    make('repOverview1', { type:'line', data:{ labels:["Jan","Feb","Mar","Apr","May"], datasets:[{label:"Avg CGPA", data:[3.0,3.1,3.2,3.35,3.4], borderColor:"#3b82f6", backgroundColor:"rgba(59,130,246,.15)", tension:.3 }]}, options:{responsive:true, maintainAspectRatio:false}});
    make('repOverview2', { type:'bar', data:{ labels:["Honors","At-Risk","Probation"], datasets:[{label:"Students", data:[12,5,3], backgroundColor:["#10b981","#f59e0b","#ef4444"]}]}, options:{responsive:true, maintainAspectRatio:false}});

    // Academic report charts
    make('repAcademic1', { type:'bar', data:{ labels:["Excellent","Good","Satisfactory","Needs Improvement"], datasets:[{label:"Students", data:[15,30,20,5], backgroundColor:"#3b82f6"}]}, options:{responsive:true, maintainAspectRatio:false}});
    make('repAcademic2', { type:'line', data:{ labels:["Sem 1","Sem 2","Sem 3","Sem 4"], datasets:[{label:"CGPA Progress", data:[2.8,3.0,3.2,3.5], borderColor:"#10b981", tension:.3}]}, options:{responsive:true, maintainAspectRatio:false}});

    // At-risk charts
    make('repRisk1', { type:'doughnut', data:{ labels:["Probation","CGPA < 2.5"], datasets:[{data:[4,6], backgroundColor:["#ef4444","#f59e0b"]}]}, options:{responsive:true, maintainAspectRatio:false}});
    make('repRisk2', { type:'bar', data:{ labels:["Student A","Student B","Student C","Student D"], datasets:[{label:"CGPA", data:[2.0,1.8,2.2,1.9], backgroundColor:"#ef4444"}]}, options:{responsive:true, maintainAspectRatio:false, scales:{y:{min:0,max:4}}}});

    // Performance charts
    make('repPerf1', { type:'bar', data:{ labels:["UEIS"], datasets:[{label:"Avg CGPA", data:[3.35], backgroundColor:"#6366f1"}]}, options:{responsive:true, maintainAspectRatio:false, scales:{y:{min:0,max:4}}}});
    make('repPerf2', { type:'line', data:{ labels:["2021","2022","2023","2024"], datasets:[{label:"Trend", data:[3.1,3.2,3.25,3.35], borderColor:"#10b981", tension:.3}]}, options:{responsive:true, maintainAspectRatio:false, scales:{y:{min:0,max:4}}}});
    make('repPerf3', { type:'pie', data:{ labels:["Excellent","Good","Needs Improvement"], datasets:[{data:[40,45,15], backgroundColor:["#10b981","#3b82f6","#f59e0b"]}]}, options:{responsive:true, maintainAspectRatio:false}});
}

// ===== Export / Print / Email (kept from your code) =====
function exportReport() {
    const reportData = <?= json_encode($reportData) ?>;
    const reportType = '<?= $reportType ?>';
    let csvContent = '';
    if (reportType === 'academic' && Array.isArray(reportData)) {
        csvContent = 'Student ID,Name,Program,CGPA,Completed Credits,Total Credits,Status\n';
        reportData.forEach(student => {
            csvContent += `"${student.student_id}","${student.name}","${student.program}","${student.cgpa || 'N/A'}","${student.completed_credits}","${student.total_credits}","${student.status}"\n`;
        });
    } else if (reportType === 'at-risk' && Array.isArray(reportData)) {
        csvContent = 'Student ID,Name,Program,CGPA,Status,Intervention Required\n';
        reportData.forEach(student => {
            csvContent += `"${student.student_id}","${student.name}","${student.program}","${student.cgpa || 'N/A'}","${student.status}","Yes"\n`;
        });
    } else {
        csvContent = 'Metric,Value\n';
        Object.entries(reportData || {}).forEach(([key, value]) => {
            csvContent += `"${key}","${value}"\n`;
        });
    }
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url  = window.URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href = url;
    a.download = `${reportType}_report_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
    if (window.SPMS?.showToast) SPMS.showToast('Report exported successfully!', 'success');
}

function printReport() {
    const reportContent = document.getElementById('reportContent').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Academic Report - ${new Date().toLocaleDateString()}</title>
            <link rel="stylesheet" href="assets/css/style.css">
            <style>
                @media print {
                    .btn, .filters { display: none !important; }
                    .card { box-shadow: none; border: 1px solid #ddd; }
                }
                body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Inter, Arial; }
            </style>
        </head>
        <body>
            <div style="padding: 2rem;">
                <h1>Student Performance Monitoring System</h1>
                <h2>Academic Report - ${new Date().toLocaleDateString()}</h2>
                ${reportContent}
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

function emailReport() {
    const subject = encodeURIComponent(`Academic Report - ${new Date().toLocaleDateString()}`);
    const body    = encodeURIComponent('Please find the academic report attached. Generated from Student Performance Monitoring System.');
    window.location.href = `mailto:?subject=${subject}&body=${body}`;
}
</script>
