<?php
// $locationData = getStudentLocationData($pdo);
$selectedStudentId = $_GET['student_id'] ?? null;

// Sample location data for students who have enabled location sharing
$sampleLocations = [
    [
        'id' => 1,
        'name' => 'Anya Taylor-Joy',
        'studentId' => 'A0001',
        'location' => [
        
            'type' => 'internship',
            'address' => 'PwC Malaysia',
            'lastUpdated' => date('Y-m-d H:i:s')
        ]
    ],
    [
        'id' => 2,
        'name' => 'Austin Butler',
        'studentId' => 'A0002',
        'location' => [
        
            'type' => 'project',
            'address' => 'UOW Malaysia',
            'lastUpdated' => date('Y-m-d H:i:s', strtotime('-2 hours'))
        ]
    ],
    [
        'id' => 4,
        'name' => 'Gerard Butler',
        'studentId' => 'A0003',
        'location' => [
            
            'type' => 'campus',
            'address' => 'UOW Malaysia',
            'lastUpdated' => date('Y-m-d H:i:s', strtotime('-1 hour'))
        ]
    ]
];

// Use sample data if no real location data
if (empty($locationData)) {
    $locationData = $sampleLocations;
}
?>

<div class="page-header">
    <h1>Student Location Tracking</h1>
    <p>Monitor student locations during internships, projects, and off-campus events</p>
</div>

<!-- Location Controls -->
<div class="card" style="margin-bottom: 2rem;">
    <div class="card-content">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div class="form-group" style="margin: 0;">
                    <select class="form-select" onchange="filterByStudent(this.value)">
                        <option value="">All Students</option>
                        <?php foreach ($locationData as $student): ?>
                            <option value="<?= $student['id'] ?>" <?= $selectedStudentId == $student['id'] ? 'selected' : '' ?>>
                                <?= sanitizeHtml($student['name']) ?> (<?= sanitizeHtml($student['studentId']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="display: flex; align-items: center; gap: 1rem; font-size: 0.875rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 12px; height: 12px; background: #3b82f6; border-radius: 50%;"></div>
                        <span>Internships (<?= count(array_filter($locationData, fn($s) => $s['location']['type'] === 'internship')) ?>)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 12px; height: 12px; background: #10b981; border-radius: 50%;"></div>
                        <span>Projects (<?= count(array_filter($locationData, fn($s) => $s['location']['type'] === 'project')) ?>)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 12px; height: 12px; background: #6b7280; border-radius: 50%;"></div>
                        <span>Campus (<?= count(array_filter($locationData, fn($s) => $s['location']['type'] === 'campus')) ?>)</span>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-shield-alt" style="color: #10b981;"></i>
                <span style="font-size: 0.875rem; color: #64748b;">Privacy Protected</span>
            </div>
        </div>
    </div>
</div>

<!-- Map + Student List wrapper -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">

    <!-- Map Card -->
    <div class="card">
        <div class="card-header">
            <h2>Student Locations Map</h2>
        </div>
        <div class="card-content">
            <img src="campus-map.png" 
                 alt="Campus Map" 
                 style="width: 800px; height: auto; display: block; margin: auto;">
        </div>
    </div>

    <!-- Student Location List Card -->
    <div class="card">
        <div class="card-header">
            <h2>Students Currently Tracked</h2>
        </div>
        <div class="card-content">
            <?php if (empty($locationData)): ?>
                <div style="text-align: center; padding: 2rem; color: #64748b;">
                    <i class="fas fa-map-pin" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                    <p>No students with location sharing enabled</p>
                </div>
            <?php else: ?>
                <div style="max-height: 500px; overflow-y: auto;">
                    <?php foreach ($locationData as $student): ?>
                        <div class="student-location-item" 
                             data-student-id="<?= $student['id'] ?>" 
                             style="padding: 1rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: background 0.2s;"
                             onclick="focusOnStudent(<?= $student['id'] ?>)">
                             
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <div style="width: 12px; height: 12px; background: <?= getLocationTypeColor($student['location']['type']) ?>; border-radius: 50%; flex-shrink: 0;"></div>
                                <div style="flex: 1;">
                                    <div style="font-weight: 600; color: #1e293b;"><?= sanitizeHtml($student['name']) ?></div>
                                    <div style="font-size: 0.8rem; color: #64748b;"><?= sanitizeHtml($student['studentId']) ?></div>
                                    
                                    <div style="margin-top: 0.5rem;">
                                        <div style="font-size: 0.875rem; color: #374151;">
                                            <i class="fas fa-map-marker-alt" style="color: #64748b; margin-right: 0.25rem;"></i>
                                            <?= sanitizeHtml($student['location']['address']) ?>
                                        </div>
                                        
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.5rem;">
                                            <span class="badge" style="background: <?= getLocationTypeColor($student['location']['type']) ?>; color: white; font-size: 0.7rem;">
                                                <?= ucfirst($student['location']['type']) ?>
                                            </span>
                                            <span style="font-size: 0.75rem; color: #94a3b8;">
                                                <?= formatDate($student['location']['lastUpdated']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div> 


<!-- Location Statistics -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2>Location Analytics</h2>
    </div>
    <div class="card-content">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem;">
            <div style="text-align: center; padding: 1rem; background: #f0f9ff; border-radius: 0.5rem;">
                <div style="font-size: 2rem; font-weight: bold; color: #3b82f6;">
                    <?= count(array_filter($locationData, fn($s) => $s['location']['type'] === 'internship')) ?>
                </div>
                <div style="font-size: 0.875rem; color: #64748b;">Students in Internships</div>
            </div>
            
            <div style="text-align: center; padding: 1rem; background: #f0fdf4; border-radius: 0.5rem;">
                <div style="font-size: 2rem; font-weight: bold; color: #10b981;">
                    <?= count(array_filter($locationData, fn($s) => $s['location']['type'] === 'project')) ?>
                </div>
                <div style="font-size: 0.875rem; color: #64748b;">Off-Campus Projects</div>
            </div>
            
            <div style="text-align: center; padding: 1rem; background: #f9fafb; border-radius: 0.5rem;">
                <div style="font-size: 2rem; font-weight: bold; color: #6b7280;">
                    <?= count(array_filter($locationData, fn($s) => $s['location']['type'] === 'campus')) ?>
                </div>
                <div style="font-size: 0.875rem; color: #64748b;">On Campus</div>
            </div>
            
            <div style="text-align: center; padding: 1rem; background: #fffbeb; border-radius: 0.5rem;">
                <div style="font-size: 2rem; font-weight: bold; color: #f59e0b;">
                    <?= count($locationData) ?>
                </div>
                <div style="font-size: 0.875rem; color: #64748b;">Total Tracked</div>
            </div>
        </div>
    </div>
</div>

<?php
function getLocationTypeColor($type) {
    switch ($type) {
        case 'internship': return '#3b82f6';
        case 'project': return '#10b981';
        case 'campus': return '#6b7280';
        case 'event': return '#f59e0b';
        default: return '#3b82f6';
    }
}
?>

<style>
.student-location-item:hover {
    background: #f8fafc;
}

.student-location-item.selected {
    background: #eff6ff;
    border-left: 4px solid #3b82f6;
}
</style>

