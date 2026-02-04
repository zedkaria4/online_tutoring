<?php
require_once 'config.php';
require_once 'auth.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: dashboard.php");
    exit();
}

// معالجة تسجيل المادة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    $course_id = (int)$_POST['course_id'];
    
    // التحقق من عدم تسجيل الطالب مسبقاً
    $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $course_id]);
        $_SESSION['message'] = "تم تسجيلك في المادة بنجاح!";
    } else {
        $_SESSION['error'] = "أنت مسجل بالفعل في هذه المادة!";
    }
}

// جلب المواد المسجل فيها الطالب
$stmt = $pdo->prepare("SELECT c.* FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$enrolled_courses = $stmt->fetchAll();

// جلب جميع المواد المتاحة
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id NOT IN (SELECT course_id FROM enrollments WHERE student_id = ?)");
$stmt->execute([$_SESSION['user_id']]);
$available_courses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المواد الدراسية</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <h2 class="mb-4">المواد الدراسية</h2>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <!-- المواد المسجل فيها -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title">موادي المسجلة</h5>
            </div>
            <div class="card-body">
                <?php if (empty($enrolled_courses)): ?>
                    <p class="text-muted">لم تسجل في أي مواد بعد</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($enrolled_courses as $course): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                                    <p class="card-text"><?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...</p>
                                    <a href="course_details.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">الدخول إلى المادة</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- المواد المتاحة للتسجيل -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="card-title">المواد المتاحة للتسجيل</h5>
            </div>
            <div class="card-body">
                <?php if (empty($available_courses)): ?>
                    <p class="text-muted">لا توجد مواد متاحة للتسجيل حالياً</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($available_courses as $course): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                                    <p class="card-text"><?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...</p>
                                    <form method="POST">
                                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                        <button type="submit" name="enroll" class="btn btn-success">تسجيل في المادة</button>
                                    </form>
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