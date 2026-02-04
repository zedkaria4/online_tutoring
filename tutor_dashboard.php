<?php
require_once 'config.php';
require_once 'auth.php';

if ($_SESSION['role'] !== 'tutor') {
    header("Location: dashboard.php");
    exit();
}

// معالجة إضافة مادة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    
    $stmt = $pdo->prepare("INSERT INTO courses (tutor_id, title, description) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $title, $description]);
}

// معالجة إضافة درس جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_lesson'])) {
    $course_id = (int)$_POST['course_id'];
    $title = sanitize($_POST['title']);
    $content = sanitize($_POST['content']);
    $video_url = sanitize($_POST['video_url']);
    
    $stmt = $pdo->prepare("INSERT INTO lessons (course_id, title, content, video_url) VALUES (?, ?, ?, ?)");
    $stmt->execute([$course_id, $title, $content, $video_url]);
}

// جلب مواد المدرس
$stmt = $pdo->prepare("SELECT * FROM courses WHERE tutor_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$courses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المدرس</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <h2 class="mb-4">لوحة تحكم المدرس</h2>
        
        <!-- إضافة مادة جديدة -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title">إضافة مادة جديدة</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="title" class="form-label">اسم المادة</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">وصف المادة</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <button type="submit" name="add_course" class="btn btn-primary">إضافة المادة</button>
                </form>
            </div>
        </div>
        
        <!-- قائمة المواد -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="card-title">موادي الدراسية</h5>
            </div>
            <div class="card-body">
                <?php if (empty($courses)): ?>
                    <p class="text-muted">لا توجد مواد مسجلة بعد</p>
                <?php else: ?>
                    <div class="accordion" id="coursesAccordion">
                        <?php foreach ($courses as $course): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#course-<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['title']); ?>
                                </button>
                            </h2>
                            <div id="course-<?php echo $course['id']; ?>" class="accordion-collapse collapse" data-bs-parent="#coursesAccordion">
                                <div class="accordion-body">
                                    <!-- إضافة درس جديد -->
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <h6>إضافة درس جديد</h6>
                                        </div>
                                        <div class="card-body">
                                            <form method="POST">
                                                <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">عنوان الدرس</label>
                                                    <input type="text" class="form-control" name="title" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">محتوى الدرس</label>
                                                    <textarea class="form-control" name="content" rows="3"></textarea>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">رابط الفيديو (اختياري)</label>
                                                    <input type="url" class="form-control" name="video_url">
                                                </div>
                                                <button type="submit" name="add_lesson" class="btn btn-sm btn-primary">إضافة الدرس</button>
                                            </form>
                                        </div>
                                    </div>
                                    
                                    <!-- قائمة الدروس -->
                                    <h6 class="mt-3">دروس المادة</h6>
                                    <?php
                                    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ?");
                                    $stmt->execute([$course['id']]);
                                    $lessons = $stmt->fetchAll();
                                    ?>
                                    
                                    <?php if (empty($lessons)): ?>
                                        <p class="text-muted">لا توجد دروس مسجلة بعد</p>
                                    <?php else: ?>
                                        <ul class="list-group">
                                            <?php foreach ($lessons as $lesson): ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                <?php echo htmlspecialchars($lesson['title']); ?>
                                                <div>
                                                    <a href="manage_quiz.php?lesson_id=<?php echo $lesson['id']; ?>" class="btn btn-sm btn-success">إدارة الاختبار</a>
                                                    <a href="edit_lesson.php?id=<?php echo $lesson['id']; ?>" class="btn btn-sm btn-secondary">تعديل</a>
                                                </div>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>