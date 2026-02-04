<?php
require_once 'config.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// جلب إنجازات المستخدم
$stmt = $pdo->prepare("SELECT * FROM achievements WHERE student_id = ? ORDER BY earned_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$achievements = $stmt->fetchAll();

// الجوائز المتاحة
$available_badges = [
    [
        'name' => 'الحضور المثالي',
        'type' => 'attendance',
        'description' => 'حضور 10 جلسات دون غياب',
        'icon' => 'bi-calendar-check'
    ],
    [
        'name' => 'متعلم سريع',
        'type' => 'performance',
        'description' => 'إكمال دورة بنتيجة 90% أو أعلى',
        'icon' => 'bi-lightning'
    ],
    [
        'name' => 'مشارك نشط',
        'type' => 'participation',
        'description' => 'طرح 10 أسئلة في الجلسات',
        'icon' => 'bi-chat-square-text'
    ],
    [
        'name' => 'سيد الدورة',
        'type' => 'performance',
        'description' => 'إكمال 5 دورات',
        'icon' => 'bi-award'
    ],
    [
        'name' => 'طائر الصباح',
        'type' => 'attendance',
        'description' => 'حضور 5 جلسات صباحية (قبل 9 ص)',
        'icon' => 'bi-sun'
    ]
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإنجازات - منصة التعلم الإلكتروني</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .badge-card {
            transition: transform 0.3s;
            height: 100%;
        }
        .badge-card:hover {
            transform: translateY(-5px);
        }
        .earned-badge {
            border: 3px solid gold;
            background-color: #fff9e6;
        }
        .badge-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        .progress {
            height: 10px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>إنجازاتك</h2>
            <div class="text-muted">
                <?php echo count($achievements); ?> شارات مكتسبة
            </div>
        </div>
        
        <?php if (empty($achievements)): ?>
            <div class="alert alert-info">
                لم تحصل على أي شارات بعد. شارك في الجلسات وأكمل الدورات لتحقيق الإنجازات!
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-3 g-4 mb-5">
                <?php foreach ($achievements as $achievement): ?>
                    <div class="col">
                        <div class="card badge-card earned-badge">
                            <div class="card-body text-center">
                                <div class="badge-icon text-warning">
                                    <i class="bi bi-<?php 
                                        $icon = 'award-fill';
                                        foreach ($available_badges as $badge) {
                                            if ($badge['name'] === $achievement['badge_name']) {
                                                $icon = $badge['icon'];
                                                break;
                                            }
                                        }
                                        echo $icon;
                                    ?>"></i>
                                </div>
                                <h5 class="card-title"><?php echo htmlspecialchars($achievement['badge_name']); ?></h5>
                                <p class="card-text">
                                    <?php 
                                        $desc = '';
                                        foreach ($available_badges as $badge) {
                                            if ($badge['name'] === $achievement['badge_name']) {
                                                $desc = $badge['description'];
                                                break;
                                            }
                                        }
                                        echo htmlspecialchars($desc);
                                    ?>
                                </p>
                                <small class="text-muted">تم الحصول عليها في <?php echo date('Y-m-d', strtotime($achievement['earned_at'])); ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <h3 class="mb-4">الشارات المتاحة</h3>
        <div class="row row-cols-1 row-cols-md-3 g-4">
            <?php foreach ($available_badges as $badge): ?>
                <?php 
                    $earned = false;
                    foreach ($achievements as $achievement) {
                        if ($achievement['badge_name'] === $badge['name']) {
                            $earned = true;
                            break;
                        }
                    }
                ?>
                <div class="col">
                    <div class="card badge-card <?php echo $earned ? 'earned-badge' : ''; ?>">
                        <div class="card-body text-center">
                            <div class="badge-icon <?php echo $earned ? 'text-warning' : 'text-secondary'; ?>">
                                <i class="bi <?php echo $badge['icon']; ?>"></i>
                            </div>
                            <h5 class="card-title"><?php echo htmlspecialchars($badge['name']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars($badge['description']); ?></p>
                            
                            <?php if (!$earned): ?>
                                <?php 
                                    $progress = 0;
                                    if ($badge['name'] === 'الحضور المثالي') {
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM session_attendance WHERE student_id = ?");
                                        //$stmt->execute([$_SESSION['user_id']]);
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments e JOIN sessions s ON e.course_id = s.course_id WHERE e.student_id = ?");
                                            $stmt->execute([$_SESSION['user_id']]);
                                            $attended = $stmt->fetchColumn();
                                            $progress = min(100, ($attended / 10) * 100);
                                        $attended = $stmt->fetchColumn();
                                        $progress = min(100, ($attended / 10) * 100);
                                    }
                                ?>
                                
                                <div class="progress mt-3">
                                    <div class="progress-bar" role="progressbar" style="width: <?php echo $progress; ?>%" 
                                        aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100">
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo round($progress); ?>% مكتمل</small>
                            <?php else: ?>
                                <span class="badge bg-success">مكتسب</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>