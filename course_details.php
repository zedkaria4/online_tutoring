<?php
require_once 'config.php';
require_once 'auth.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: dashboard.php");
    exit();
}

$course_id = (int)$_GET['id'];

// التحقق من أن الطالب مسجل في المادة
$stmt = $pdo->prepare("SELECT c.* FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? AND c.id = ?");
$stmt->execute([$_SESSION['user_id'], $course_id]);
$course = $stmt->fetch();

if (!$course) {
    header("Location: student_courses.php");
    exit();
}

// جلب دروس المادة
$stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY created_at");
$stmt->execute([$course_id]);
$lessons = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><?php echo htmlspecialchars($course['title']); ?></h2>
            <a href="student_courses.php" class="btn btn-outline-secondary">العودة إلى المواد</a>
        </div>
        
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">وصف المادة</h5>
                <p class="card-text"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
            </div>
        </div>
        
        <h4 class="mb-3">دروس المادة</h4>
        
        <?php if (empty($lessons)): ?>
            <div class="alert alert-info">لا توجد دروس متاحة حالياً</div>
        <?php else: ?>
            <div class="accordion" id="lessonsAccordion">
                <?php foreach ($lessons as $lesson): ?>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#lesson-<?php echo $lesson['id']; ?>">
                            <?php echo htmlspecialchars($lesson['title']); ?>
                        </button>
                    </h2>
                    <div id="lesson-<?php echo $lesson['id']; ?>" class="accordion-collapse collapse" data-bs-parent="#lessonsAccordion">
                        <div class="accordion-body">
                            <?php if ($lesson['video_url']): ?>
                            <div class="ratio ratio-16x9 mb-3">
                                <iframe src="<?php echo htmlspecialchars($lesson['video_url']); ?>" allowfullscreen></iframe>
                            </div>
                            <?php endif; ?>
                            
                            <div class="lesson-content mb-4">
                                <?php echo nl2br(htmlspecialchars($lesson['content'])); ?>
                            </div>
                            
                            <!-- اختبار الدرس إن وجد -->
                            <?php
                            $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE lesson_id = ?");
                            $stmt->execute([$lesson['id']]);
                            $quiz = $stmt->fetch();
                            
                            if ($quiz): ?>
                            <div class="card mt-3">
                                <div class="card-header bg-warning">
                                    <h5 class="card-title mb-0">اختبار الدرس</h5>
                                </div>
                                <div class="card-body">
                                    <h6><?php echo htmlspecialchars($quiz['title']); ?></h6>
                                    <p>درجة النجاح: <?php echo $quiz['passing_score']; ?>%</p>
                                    
                                    <?php
                                    $stmt = $pdo->prepare("SELECT * FROM quiz_results WHERE quiz_id = ? AND student_id = ?");
                                    $stmt->execute([$quiz['id'], $_SESSION['user_id']]);
                                    $result = $stmt->fetch();
                                    ?>
                                    
                                    <?php if ($result): ?>
                                        <div class="alert <?php echo $result['score'] >= $quiz['passing_score'] ? 'alert-success' : 'alert-danger'; ?>">
                                            نتيجتك: <?php echo $result['score']; ?>% - 
                                            <?php echo $result['score'] >= $quiz['passing_score'] ? 'ناجح' : 'راسب'; ?>
                                        </div>
                                        <a href="view_result.php?id=<?php echo $result['id']; ?>" class="btn btn-outline-primary">عرض النتيجة</a>
                                    <?php else: ?>
                                        <a href="take_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-primary">بدء الاختبار</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>