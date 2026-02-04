<?php
require_once 'config.php';
require_once 'auth.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: dashboard.php");
    exit();
}

$result_id = (int)$_GET['id'];

// جلب معلومات النتيجة
$stmt = $pdo->prepare("SELECT r.*, q.title AS quiz_title, q.passing_score, 
                      l.title AS lesson_title, c.title AS course_title
                      FROM quiz_results r
                      JOIN quizzes q ON r.quiz_id = q.id
                      JOIN lessons l ON q.lesson_id = l.id
                      JOIN courses c ON l.course_id = c.id
                      WHERE r.id = ? AND r.student_id = ?");
$stmt->execute([$result_id, $_SESSION['user_id']]);
$result = $stmt->fetch();

if (!$result) {
    header("Location: student_courses.php");
    exit();
}

// جلب الأسئلة والإجابات
$stmt = $pdo->prepare("SELECT q.id AS question_id, q.question, q.question_type, 
                      o.id AS option_id, o.option_text, o.is_correct
                      FROM quiz_questions q
                      JOIN question_options o ON q.id = o.question_id
                      WHERE q.quiz_id = ?
                      ORDER BY q.id, o.id");
$stmt->execute([$result['quiz_id']]);
$questions_data = $stmt->fetchAll();

// تنظيم البيانات
$questions = [];
foreach ($questions_data as $row) {
    if (!isset($questions[$row['question_id']])) {
        $questions[$row['question_id']] = [
            'question' => $row['question'],
            'type' => $row['question_type'],
            'options' => []
        ];
    }
    $questions[$row['question_id']]['options'][$row['option_id']] = [
        'text' => $row['option_text'],
        'is_correct' => $row['is_correct']
    ];
}

// جلب إجابات الطالب
$stmt = $pdo->prepare("SELECT question_id, GROUP_CONCAT(option_id) AS selected_options 
                      FROM student_answers 
                      WHERE result_id = ?
                      GROUP BY question_id");
$stmt->execute([$result_id]);
$student_answers = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نتيجة الاختبار - <?php echo htmlspecialchars($result['quiz_title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .question-card {
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
        }
        .correct-answer {
            background-color: #d4edda;
        }
        .wrong-answer {
            background-color: #f8d7da;
        }
        .user-answer {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <div class="card mb-4">
            <div class="card-header <?php echo $result['score'] >= $result['passing_score'] ? 'bg-success' : 'bg-danger'; ?> text-white">
                <h4 class="card-title mb-0">نتيجة الاختبار: <?php echo $result['score']; ?>%</h4>
            </div>
            <div class="card-body">
                <p class="card-text"><strong>الحالة:</strong> 
                    <?php echo $result['score'] >= $result['passing_score'] ? 
                        '<span class="text-success">ناجح</span>' : 
                        '<span class="text-danger">راسب</span>'; ?>
                </p>
                <p class="card-text"><strong>المادة:</strong> <?php echo htmlspecialchars($result['course_title']); ?></p>
                <p class="card-text"><strong>الدرس:</strong> <?php echo htmlspecialchars($result['lesson_title']); ?></p>
                <p class="card-text"><strong>عنوان الاختبار:</strong> <?php echo htmlspecialchars($result['quiz_title']); ?></p>
                <p class="card-text"><strong>تاريخ الإجراء:</strong> <?php echo date('Y-m-d H:i', strtotime($result['taken_at'])); ?></p>
            </div>
        </div>
        
        <h4 class="mb-3">تفاصيل الإجابات</h4>
        
        <?php foreach ($questions as $question_id => $question): ?>
        <div class="card question-card">
            <div class="card-body">
                <h5 class="card-title"><?php echo htmlspecialchars($question['question']); ?></h5>
                
                <?php 
                $user_selected = isset($student_answers[$question_id]) ? explode(',', $student_answers[$question_id]) : [];
                $all_correct = true;
                ?>
                
                <ul class="list-group">
                    <?php foreach ($question['options'] as $option_id => $option): ?>
                    <?php
                    $is_user_answer = in_array($option_id, $user_selected);
                    $class = '';
                    
                    if ($option['is_correct']) {
                        $class = 'correct-answer';
                    } elseif ($is_user_answer) {
                        $class = 'wrong-answer';
                        $all_correct = false;
                    }
                    ?>
                    <li class="list-group-item <?php echo $class; ?>">
                        <?php if ($is_user_answer): ?>
                        <span class="user-answer">✓</span>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($option['text']); ?>
                        <?php if ($option['is_correct'] && !$is_user_answer && $question['type'] !== 'short_answer'): ?>
                        <span class="float-left text-success">(الإجابة الصحيحة)</span>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                
                <?php if ($question['type'] === 'short_answer'): ?>
                <div class="mt-3">
                    <strong>إجابتك:</strong>
                    <p><?php echo isset($student_answers[$question_id]) ? htmlspecialchars($student_answers[$question_id]) : 'لم يتم الإجابة'; ?></p>
                </div>
                <?php endif; ?>
                
                <div class="mt-3">
                    <?php if ($all_correct && !empty($user_selected)): ?>
                    <span class="badge bg-success">إجابة صحيحة</span>
                    <?php elseif (!empty($user_selected)): ?>
                    <span class="badge bg-danger">إجابة خاطئة</span>
                    <?php else: ?>
                    <span class="badge bg-secondary">لم يتم الإجابة</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div class="text-center mt-4">
            <a href="course_details.php?id=<?php echo $result['course_id']; ?>" class="btn btn-primary">العودة إلى المادة</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>