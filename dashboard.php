<?php
require_once 'config.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user data
$stmt = $pdo->prepare("SELECT users.*, profiles.full_name FROM users JOIN profiles ON users.id = profiles.user_id WHERE users.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get upcoming sessions
$stmt = $pdo->prepare("
    SELECT s.*, c.title as course_title 
    FROM sessions s
    JOIN courses c ON s.course_id = c.id
    JOIN enrollments e ON c.id = e.course_id
    WHERE e.student_id = ? AND s.start_time > NOW()
    ORDER BY s.start_time ASC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$upcoming_sessions = $stmt->fetchAll();

// Get achievements
$stmt = $pdo->prepare("SELECT * FROM achievements WHERE student_id = ? ORDER BY earned_at DESC LIMIT 3");
$stmt->execute([$_SESSION['user_id']]);
$achievements = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Online Tutoring Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .sidebar { min-height: 100vh; }
        .card { margin-bottom: 20px; transition: transform 0.2s; }
        .card:hover { transform: translateY(-5px); }
        .badge-icon { font-size: 2rem; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white">Online Tutoring</h4>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active text-white" href="dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="courses.php">
                                <i class="bi bi-book me-2"></i>My Courses
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="schedule.php">
                                <i class="bi bi-calendar3 me-2"></i>Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="whiteboard.php">
                                <i class="bi bi-easel me-2"></i>Interactive Whiteboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="achievements.php">
                                <i class="bi bi-trophy me-2"></i>Achievements
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="settings.php">
                                <i class="bi bi-gear me-2"></i>Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?logout=1">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">Share</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Upcoming Sessions -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <i class="bi bi-calendar-event me-2"></i>Upcoming Sessions
                            </div>
                            <div class="card-body">
                                <?php if (empty($upcoming_sessions)): ?>
                                    <p>No upcoming sessions scheduled.</p>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($upcoming_sessions as $session): ?>
                                            <a href="session.php?id=<?php echo $session['id']; ?>" class="list-group-item list-group-item-action">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h5 class="mb-1"><?php echo htmlspecialchars($session['title']); ?></h5>
                                                    <small><?php echo date('M j, g:i a', strtotime($session['start_time'])); ?></small>
                                                </div>
                                                <p class="mb-1"><?php echo htmlspecialchars($session['course_title']); ?></p>
                                                <small class="text-muted">Duration: <?php 
                                                    $start = new DateTime($session['start_time']);
                                                    $end = new DateTime($session['end_time']);
                                                    echo $start->diff($end)->format('%h hours %i minutes');
                                                ?></small>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <a href="schedule.php" class="btn btn-outline-primary mt-3">View Full Schedule</a>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Achievements -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <i class="bi bi-trophy me-2"></i>Recent Achievements
                            </div>
                            <div class="card-body">
                                <?php if (empty($achievements)): ?>
                                    <p>No achievements yet. Attend sessions and participate to earn badges!</p>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($achievements as $achievement): ?>
                                            <div class="col-md-4 text-center mb-3">
                                                <div class="badge-icon text-warning">
                                                    <i class="bi bi-award-fill"></i>
                                                </div>
                                                <h6><?php echo htmlspecialchars($achievement['badge_name']); ?></h6>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($achievement['earned_at'])); ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <a href="achievements.php" class="btn btn-outline-success mt-3">View All Achievements</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="bi bi-book text-primary" style="font-size: 2rem;"></i>
                                <h5 class="card-title mt-2">Browse Courses</h5>
                                <p class="card-text">Find new courses to enroll in and expand your knowledge.</p>
                                <a href="courses.php" class="btn btn-primary">Explore</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="bi bi-calendar-plus text-info" style="font-size: 2rem;"></i>
                                <h5 class="card-title mt-2">Schedule Session</h5>
                                <p class="card-text">Book a one-on-one session with your tutor.</p>
                                <a href="schedule.php" class="btn btn-info">Schedule</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="bi bi-people text-success" style="font-size: 2rem;"></i>
                                <h5 class="card-title mt-2">Join Community</h5>
                                <p class="card-text">Connect with other students and tutors in discussion forums.</p>
                                <a href="community.php" class="btn btn-success">Connect</a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>