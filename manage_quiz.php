<?php
require_once 'config.php';
require_once 'auth.php';

if ($_SESSION['role'] !== 'tutor') {
    header("Location: dashboard.php");
    exit();
}

$lesson_id = (int)$_GET['lesson_id'];

// جلب معلومات الدرس
$stmt = $pdo->prepare("SELECT l.*, c.title AS course_title FROM lessons l JOIN courses c ON l.course_id = c.id WHERE l.id = ?");
$stmt->execute([$lesson_id]);
$lesson = $stmt->fetch();

if (!$lesson) {
    header("Location: tutor_dashboard.php");
    exit();
}

// معالجة إضافة اختبار
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_quiz'])) {
    $title = sanitize($_POST['title']);
    $passing_score = (int)$_POST['passing_score'];
    
    $stmt = $pdo->prepare("INSERT INTO quizzes (lesson_id, title, passing_score) VALUES (?, ?, ?)");
    $stmt->execute([$lesson_id, $title, $passing_score]);
    $quiz_id = $pdo->lastInsertId();
    
    // إضافة الأسئلة
    foreach ($_POST['questions'] as $question) {
        $q_text = sanitize($question['text']);
        $q_type = sanitize($question['type']);
        
        $stmt = $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question, question_type) VALUES (?, ?, ?)");
        $stmt->execute([$quiz_id, $q_text, $q_type]);
        $question_id = $pdo->lastInsertId();
        
        // إضافة الخيارات للإجابة
        foreach ($question['options'] as $option) {
            $o_text = sanitize($option['text']);
            $is_correct = isset($option['correct']) ? 1 : 0;
            
            $stmt = $pdo->prepare("INSERT INTO question_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
            $stmt->execute([$question_id, $o_text, $is_correct]);
        }
    }
    
    $_SESSION['message'] = "تم إضافة الاختبار بنجاح!";
    header("Location: manage_quiz.php?lesson_id=$lesson_id");
    exit();
}

// جلب الاختبارات الموجودة
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE lesson_id = ?");
$stmt->execute([$lesson_id]);
$quizzes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الاختبارات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .question-container {
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .option-item {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-4">
        <h2 class="mb-4">إدارة الاختبارات - <?php echo htmlspecialchars($lesson['title']); ?></h2>
        <p class="text-muted">المادة: <?php echo htmlspecialchars($lesson['course_title']); ?></p>
        
        <!-- إضافة اختبار جديد -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title">إنشاء اختبار جديد</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="quizForm">
                    <div class="mb-3">
                        <label for="quizTitle" class="form-label">عنوان الاختبار</label>
                        <input type="text" class="form-control" id="quizTitle" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="passingScore" class="form-label">درجة النجاح (%)</label>
                        <input type="number" class="form-control" id="passingScore" name="passing_score" min="1" max="100" value="60" required>
                    </div>
                    
                    <h5 class="mt-4">أسئلة الاختبار</h5>
                    <div id="questionsContainer">
                        <!-- الأسئلة ستضاف هنا ديناميكيًا -->
                    </div>
                    
                    <button type="button" class="btn btn-secondary mt-3" id="addQuestionBtn">إضافة سؤال جديد</button>
                    <button type="submit" name="add_quiz" class="btn btn-primary mt-3">حفظ الاختبار</button>
                </form>
            </div>
        </div>
        
        <!-- قائمة الاختبارات الموجودة -->
        <?php if (!empty($quizzes)): ?>
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="card-title">الاختبارات الموجودة</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>عنوان الاختبار</th>
                                <th>درجة النجاح</th>
                                <th>عدد الأسئلة</th>
                                <th>إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quizzes as $quiz): ?>
                            <?php
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?");
                            $stmt->execute([$quiz['id']]);
                            $questions_count = $stmt->fetchColumn();
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                <td><?php echo $quiz['passing_score']; ?>%</td>
                                <td><?php echo $questions_count; ?></td>
                                <td>
                                    <a href="view_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-primary">عرض</a>
                                    <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-secondary">تعديل</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // إضافة سؤال جديد
        document.getElementById('addQuestionBtn').addEventListener('click', function() {
            const questionId = Date.now();
            const questionsContainer = document.getElementById('questionsContainer');
            
            const questionDiv = document.createElement('div');
            questionDiv.className = 'question-container';
            questionDiv.innerHTML = `
                <div class="mb-3">
                    <label class="form-label">نص السؤال</label>
                    <input type="text" class="form-control" name="questions[${questionId}][text]" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">نوع السؤال</label>
                    <select class="form-select" name="questions[${questionId}][type]">
                        <option value="multiple_choice">اختيار متعدد</option>
                        <option value="true_false">صح/خطأ</option>
                        <option value="short_answer">إجابة قصيرة</option>
                    </select>
                </div>
                <div class="options-container mb-3">
                    <label class="form-label">خيارات الإجابة</label>
                    <div class="option-item">
                        <div class="input-group mb-2">
                            <input type="text" class="form-control" name="questions[${questionId}][options][0][text]" placeholder="نص الخيار">
                            <div class="input-group-text">
                                <input type="checkbox" name="questions[${questionId}][options][0][correct]"> صحيح
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary add-option-btn">إضافة خيار</button>
                <button type="button" class="btn btn-sm btn-outline-danger remove-question-btn">حذف السؤال</button>
            `;
            
            questionsContainer.appendChild(questionDiv);
            
            // إضافة خيار جديد
            questionDiv.querySelector('.add-option-btn').addEventListener('click', function() {
                const optionsContainer = questionDiv.querySelector('.options-container');
                const optionIndex = optionsContainer.querySelectorAll('.option-item').length;
                
                const optionDiv = document.createElement('div');
                optionDiv.className = 'option-item';
                optionDiv.innerHTML = `
                    <div class="input-group mb-2">
                        <input type="text" class="form-control" name="questions[${questionId}][options][${optionIndex}][text]" placeholder="نص الخيار">
                        <div class="input-group-text">
                            <input type="checkbox" name="questions[${questionId}][options][${optionIndex}][correct]"> صحيح
                        </div>
                        <button type="button" class="btn btn-outline-danger remove-option-btn">حذف</button>
                    </div>
                `;
                
                optionsContainer.appendChild(optionDiv);
                
                // حذف الخيار
                optionDiv.querySelector('.remove-option-btn').addEventListener('click', function() {
                    optionDiv.remove();
                });
            });
            
            // حذف السؤال
            questionDiv.querySelector('.remove-question-btn').addEventListener('click', function() {
                questionDiv.remove();
            });
        });
    </script>
</body>
</html>