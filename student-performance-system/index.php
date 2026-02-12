<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

/* --- API Router (avoids /api 404s and http/https path issues) --- */
if (isset($_GET['api'])) {
    header('Content-Type: application/json');

    switch ($_GET['api']) {
        case 'get_student':
            require __DIR__ . '/api/get_student.php';
            break;
        case 'add_student':
            require __DIR__ . '/api/add-student.php';
            break;
        case 'update_student':
            require __DIR__ . '/api/update-student.php';
            break;
        case 'delete_student':
            require __DIR__ . '/api/delete-student.php';
            break;
		case 'get_course':   require __DIR__ . '/api/get_course.php'; break;
		case 'add_course':   require __DIR__ . '/api/add-course.php'; break;
		case 'update_course':require __DIR__ . '/api/update-course.php'; break;
		case 'delete_course':require __DIR__ . '/api/delete-course.php'; break;

        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Unknown API']);
    }
    exit;
}


// Get current page
$page = $_GET['page'] ?? 'dashboard';
$validPages = ['dashboard', 'students', 'student-profile', 'courses', 'collaboration', 'location-tracking', 'reports', 'data-import', 'data-storytelling'];

if (!in_array($page, $validPages)) {
    $page = 'dashboard';
}

// Get dashboard metrics for all pages
$metrics = getDashboardMetrics($pdo);
$recentNotifications = getRecentNotifications($pdo, 5);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Performance Monitoring System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
</head>
<body>
    <!-- Top Header -->
<header class="top-header">
    <div class="header-content">
        <div class="logo">
            <img src="uow-logo.png" alt="UOW Malaysia" style="height: 40px; margin-right: 10px;" onerror="this.style.display='none'">
            <span>University of Wollongong Malaysia</span>
        </div>
        
        <div class="header-actions">
            <!-- Notifications -->
            <div class="notifications" onclick="toggleNotifications()">
                <i class="fas fa-bell"></i>
                <?php if (count($recentNotifications) > 0): ?>
                    <span class="notification-badge"><?= count($recentNotifications) ?></span>
                <?php endif; ?>

                <!-- Notifications Dropdown (now inside) -->
                <div id="notifications-dropdown" class="notifications-dropdown">
                    <h4>Recent Notifications</h4>
                    <?php if (empty($recentNotifications)): ?>
                        <p class="no-notifications">No new notifications</p>
                    <?php else: ?>
                        <?php foreach (array_slice($recentNotifications, 0, 3) as $notification): ?>
                            <div class="notification-item <?= $notification['severity'] ?>">
                                <div class="notification-content">
                                    <h5><?= htmlspecialchars($notification['title']) ?></h5>
                                    <p><?= htmlspecialchars($notification['message']) ?></p>
                                    <small><?= date('M j, Y g:i A', strtotime($notification['created_at'])) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- User Profile -->
            <div class="user-profile">
                <i class="fas fa-user-circle"></i>
                <span>Program Leader</span>
            </div>
        </div>
    </div>
</header>


    <!-- Left Sidebar Navigation -->
	
    <nav class="sidebar">
	<div class="sidebar-profile">
            <div class="profile-card">
                <img src="pritesh.png" alt="Programme Leader" class="profile-image" onerror="this.style.display='none'">
                <div class="profile-info">
                    <h4>Mr. Prithesh Balamurugan</h4>
                    <p>Programme Leader</p>
                </div>
				</div>
				</div>
        <div class="sidebar-header">
            <h3>School of Computing and Creative Media (SCCM)</h3>
        </div>
        
        <ul class="nav-menu">
            <li>
                <a href="?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="?page=students" class="<?= $page === 'students' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>
                    <span>Students</span>
                </a>
            </li>
            <li>
                <a href="?page=courses" class="<?= $page === 'courses' ? 'active' : '' ?>">
                    <i class="fas fa-book"></i>
                    <span>Courses</span>
                </a>
            </li>
            <li>
                <a href="?page=collaboration" class="<?= $page === 'collaboration' ? 'active' : '' ?>">
                    <i class="fas fa-comments"></i>
                    <span>Live Chat</span>
                </a>
            </li>
            <li>
                <a href="?page=location-tracking" class="<?= $page === 'location-tracking' ? 'active' : '' ?>">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Location</span>
                </a>
            </li>
            <li>
                <a href="?page=reports" class="<?= $page === 'reports' ? 'active' : '' ?>">
                    <i class="fas fa-file-alt"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li>
                <a href="?page=data-import" class="<?= $page === 'data-import' ? 'active' : '' ?>">
                    <i class="fas fa-upload"></i>
                    <span>Import Data</span>
                </a>
            </li>
            <!--<li>
                <a href="?page=data-storytelling" class="<?= $page === 'data-storytelling' ? 'active' : '' ?>">
                    <i class="fas fa-chart-pie"></i>
                    <span>Insights</span>
                </a>
            </li>-->
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <?php
        $pageFile = "pages/{$page}.php";
        if (file_exists($pageFile)) {
            include $pageFile;
        } else {
            include 'pages/dashboard.php';
        }
        ?>
    </main>

    <!-- Scripts -->
    <script src="assets/js/script.js"></script>
    <script>
        // Pass PHP data to JavaScript
        window.spmsData = {
            metrics: <?= json_encode($metrics) ?>,
            currentPage: '<?= $page ?>',
            notifications: <?= json_encode($recentNotifications) ?>
        };
    </script>
</body>
</html>