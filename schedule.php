<?php
require_once 'config.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_session'])) {
        $course_id = sanitize($_POST['course_id']);
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $start_time = sanitize($_POST['start_time']);
        $duration = sanitize($_POST['duration']);
        
        // Calculate end time
        $start = new DateTime($start_time);
        $end = clone $start;
        $end->add(new DateInterval("PT{$duration}M"));
        $end_time = $end->format('Y-m-d H:i:s');
        
        try {
            $stmt = $pdo->prepare("INSERT INTO sessions (course_id, title, description, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$course_id, $title, $description, $start_time, $end_time]);
            
            $_SESSION['message'] = "Session scheduled successfully!";
            header("Location: schedule.php");
            exit();
        } catch (PDOException $e) {
            $error = "Error scheduling session: " . $e->getMessage();
        }
    }
}

// Get user's courses (for tutors) or enrolled courses (for students)
if ($_SESSION['role'] === 'tutor') {
    $stmt = $pdo->prepare("SELECT id, title FROM courses WHERE tutor_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("
        SELECT c.id, c.title 
        FROM courses c
        JOIN enrollments e ON c.id = e.course_id
        WHERE e.student_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
}
$courses = $stmt->fetchAll();

// Get user's timezone
$stmt = $pdo->prepare("SELECT timezone FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_timezone = $stmt->fetchColumn();

// Get scheduled sessions
if ($_SESSION['role'] === 'tutor') {
    $stmt = $pdo->prepare("
        SELECT s.*, c.title as course_title 
        FROM sessions s
        JOIN courses c ON s.course_id = c.id
        WHERE c.tutor_id = ?
        ORDER BY s.start_time ASC
    ");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("
        SELECT s.*, c.title as course_title 
        FROM sessions s
        JOIN courses c ON s.course_id = c.id
        JOIN enrollments e ON c.id = e.course_id
        WHERE e.student_id = ?
        ORDER BY s.start_time ASC
    ");
    $stmt->execute([$_SESSION['user_id']]);
}
$scheduled_sessions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule - Online Tutoring Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    <style>
        #calendar {
            max-width: 900px;
            margin: 40px auto;
        }
        .fc-event {
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <h2 class="mb-4">Schedule Management</h2>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title"><?php echo $_SESSION['role'] === 'tutor' ? 'Schedule New Session' : 'Request Session'; ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="course_id" class="form-label">Course</label>
                                <select class="form-select" id="course_id" name="course_id" required>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="title" class="form-label">Session Title</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="start_time" class="form-label">Start Time (Your timezone: <?php echo $user_timezone; ?>)</label>
                                <input type="datetime-local" class="form-control" id="start_time" name="start_time" required>
                            </div>
                            <div class="mb-3">
                                <label for="duration" class="form-label">Duration (minutes)</label>
                                <select class="form-select" id="duration" name="duration" required>
                                    <option value="30">30 minutes</option>
                                    <option value="45">45 minutes</option>
                                    <option value="60" selected>1 hour</option>
                                    <option value="90">1.5 hours</option>
                                    <option value="120">2 hours</option>
                                </select>
                            </div>
                            <button type="submit" name="create_session" class="btn btn-primary w-100">
                                <?php echo $_SESSION['role'] === 'tutor' ? 'Schedule Session' : 'Request Session'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div id="calendar"></div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title">Upcoming Sessions</h5>
            </div>
            <div class="card-body">
                <?php if (empty($scheduled_sessions)): ?>
                    <p>No sessions scheduled yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Title</th>
                                    <th>Start Time</th>
                                    <th>End Time</th>
                                    <th>Duration</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($scheduled_sessions as $session): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($session['course_title']); ?></td>
                                        <td><?php echo htmlspecialchars($session['title']); ?></td>
                                        <td><?php echo date('M j, Y g:i a', strtotime($session['start_time'])); ?></td>
                                        <td><?php echo date('M j, Y g:i a', strtotime($session['end_time'])); ?></td>
                                        <td>
                                            <?php 
                                                $start = new DateTime($session['start_time']);
                                                $end = new DateTime($session['end_time']);
                                                echo $start->diff($end)->format('%h hours %i minutes');
                                            ?>
                                        </td>
                                        <td>
                                            <a href="session.php?id=<?php echo $session['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                            <?php if ($_SESSION['role'] === 'tutor'): ?>
                                                <a href="edit_session.php?id=<?php echo $session['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: [
                    <?php foreach ($scheduled_sessions as $session): ?>
                    {
                        title: '<?php echo addslashes($session['title']); ?>',
                        start: '<?php echo $session['start_time']; ?>',
                        end: '<?php echo $session['end_time']; ?>',
                        url: 'session.php?id=<?php echo $session['id']; ?>',
                        backgroundColor: '#0d6efd',
                        borderColor: '#0d6efd'
                    },
                    <?php endforeach; ?>
                ],
                eventClick: function(info) {
                    info.jsEvent.preventDefault();
                    window.location.href = info.event.url;
                }
            });
            calendar.render();
        });
    </script>
</body>
</html>