<?php
if (!isset($_SESSION)) {
    session_start();
}

// تحديد الصفحة الحالية
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .navbar {
            padding: 0.5rem 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .nav-link {
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: all 0.3s;
        }
        .nav-link:hover, .nav-link.active {
            background-color: rgba(255,255,255,0.1);
        }
        .dropdown-menu {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            margin-left: 8px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-mortarboard"></i> منصة التعلم
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> لوحة التحكم
                        </a>
                    </li>
                    
                    <?php if ($_SESSION['role'] === 'tutor'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'tutor_dashboard.php' ? 'active' : ''; ?>" href="tutor_dashboard.php">
                            <i class="bi bi-journal-bookmark"></i> لوحة المدرس
                        </a>
                    </li>
                    <?php elseif ($_SESSION['role'] === 'student'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'student_courses.php' ? 'active' : ''; ?>" href="student_courses.php">
                            <i class="bi bi-book"></i> موادي الدراسية
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'schedule.php' ? 'active' : ''; ?>" href="schedule.php">
                            <i class="bi bi-calendar3"></i> الجدول الزمني
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'whiteboard.php' ? 'active' : ''; ?>" href="whiteboard.php">
                            <i class="bi bi-easel"></i> لوحة الرسم
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'achievements.php' ? 'active' : ''; ?>" href="achievements.php">
                            <i class="bi bi-trophy"></i> الإنجازات
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <?php if (!empty($_SESSION['profile_pic'])): ?>
                            <img src="<?php echo $_SESSION['profile_pic']; ?>" class="user-avatar" alt="صورة المستخدم">
                            <?php else: ?>
                            <i class="bi bi-person-circle"></i>
                            <?php endif; ?>
                            <?php echo $_SESSION['username'] ?? 'ضيف'; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> الملف الشخصي</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear"></i> الإعدادات</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-left"></i> تسجيل الخروج</a></li>
                        </ul>
                    </li>
                    
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link text-warning" href="admin_dashboard.php">
                            <i class="bi bi-shield-lock"></i> لوحة المدير
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // إضافة active للعناصر الفرعية
        document.querySelectorAll('.dropdown-item').forEach(item => {
            if (item.href === window.location.href) {
                item.classList.add('active');
            }
        });
    </script>
</body>
</html>