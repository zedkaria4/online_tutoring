<?php
require_once 'config.php';
require_once 'auth.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: dashboard.php");
    exit();
}

$quiz_id = (int)$_GET['id'];

// جلب معلومات الاختبار
$stmt = $pdo->prepare("SELECT q.*, l.title AS lesson_title, c.title AS course_title 
                      FROM quizzes q 
                      JOIN lessons l ON q.lesson_id = l.id 
                      JOIN courses c ON l.course_id = c.id
                      WHERE q.id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    header("Location: student_courses.php");
    exit();
}

// التحقق من أن الطالب مسجل في المادة
$stmt = $pdo->prepare("SELECT * FROM enrollments 
                      WHERE student_id = ? 
                      AND course_id = (SELECT course_id FROM lessons WHERE id = ?)");
$stmt->execute([$_SESSION['user_id'], $quiz['lesson_id']]);
$enrollment = $stmt->fetch();

if (!$enrollment) {
    header("Location: student_courses.php");
    exit();
}

// التحقق من أن الطالب لم يجر الاختبار مسبقاً
$stmt = $pdo->prepare("SELECT * FROM quiz_results WHERE quiz_id = ? AND student_id = ?");
$stmt->execute([$quiz_id, $_SESSION['user_id']]);
$previous_attempt = $stmt->fetch();

if ($previous_attempt) {
    header("Location: view_result.php?id=" . $previous_attempt['id']);
    exit();
}

// جلب أسئلة الاختبار
$stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll();

// معالجة إرسال الاختبار
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    $score = 0;
    $total_questions = count($questions);
    
    foreach ($questions as $question) {
        $stmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ? AND is_correct = 1");
        $stmt->execute([$question['id']]);
        $correct_options = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        $user_answer = $_POST['question_' . $question['id']] ?? [];
        
        if ($question['question_type'] === 'multiple_choice') {
            if (!array_diff($correct_options, $user_answer) && !array_diff($user_answer, $correct_options)) {
                $score++;
            }
        } elseif ($question['question_type'] === 'true_false') {
            if (in_array($user_answer, $correct_options)) {
                $score++;
            }
        } else {
            // إجابة قصيرة - تحتاج إلى تقييم يدوي
            $score += 0; // يمكن تعديله إذا كان هناك تصحيح يدوي
        }
    }
    
    $final_score = round(($score / $total_questions) * 100);
    
    // حفظ النتيجة
    $stmt = $pdo->prepare("INSERT INTO quiz_results (quiz_id, student_id, score) VALUES (?, ?, ?)");
    $stmt->execute([$quiz_id, $_SESSION['user_id'], $final_score]);
    $result_id = $pdo->lastInsertId();
    
    header("Location: view_result.php?id=$result_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إجراء الاختبار - <?php echo htmlspecialchars($quiz['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .question-card {
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
        }
        .options-list {
            list-style-type: none;
            padding: 0;
        }
        .option-item {
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h4 class="card-title mb-0"><?php echo htmlspecialchars($quiz['title']); ?></h4>
            </div>
            <div class="card-body">
                <p class="card-text"><strong>المادة:</strong> <?php echo htmlspecialchars($quiz['course_title']); ?></p>
                <p class="card-text"><strong>الدرس:</strong> <?php echo htmlspecialchars($quiz['lesson_title']); ?></p>
                <p class="card-text"><strong>درجة النجاح:</strong> <?php echo $quiz['passing_score']; ?>%</p>
                <p class="card-text"><strong>عدد الأسئلة:</strong> <?php echo count($questions); ?></p>
            </div>
        </div>
        
        <form method="POST" id="quizForm">
            <?php foreach ($questions as $index => $question): ?>
            <div class="card question-card">
                <div class="card-body">
                    <h5 class="card-title">السؤال <?php echo $index + 1; ?>: <?php echo htmlspecialchars($question['question']); ?></h5>
                    
                    <?php
                    $stmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ?");
                    $stmt->execute([$question['id']]);
                    $options = $stmt->fetchAll();
                    ?>
                    
                    <?php if ($question['question_type'] === 'multiple_choice'): ?>
                        <ul class="options-list">
                            <?php foreach ($options as $option): ?>
                            <li class="option-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="question_<?php echo $question['id']; ?>[]" 
                                           id="option_<?php echo $option['id']; ?>" value="<?php echo $option['id']; ?>">
                                    <label class="form-check-label" for="option_<?php echo $option['id']; ?>">
                                        <?php echo htmlspecialchars($option['option_text']); ?>
                                    </label>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif ($question['question_type'] === 'true_false'): ?>
                        <div class="options-list">
                            <?php foreach ($options as $option): ?>
                            <div class="form-check option-item">
                                <input class="form-check-input" type="radio" name="question_<?php echo $question['id']; ?>" 
                                       id="option_<?php echo $option['id']; ?>" value="<?php echo $option['id']; ?>" required>
                                <label class="form-check-label" for="option_<?php echo $option['id']; ?>">
                                    <?php echo htmlspecialchars($option['option_text']); ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <textarea class="form-control" name="question_<?php echo $question['id']; ?>" rows="3" required></textarea>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            
            <div class="text-center mt-4">
                <button type="submit" name="submit_quiz" class="btn btn-primary btn-lg">إنهاء الاختبار</button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // منع إغلاق الصفحة قبل إنهاء الاختبار
        window.addEventListener('beforeunload', function(e) {
            e.preventDefault();
            e.returnValue = 'هل أنت متأكد أنك تريد المغادرة؟ سيتم فقدان تقدمك في الاختبار.';
        });
        
        document.getElementById('quizForm').addEventListener('submit', function() {
            window.removeEventListener('beforeunload');
        });
    </script>
</body>
</html>