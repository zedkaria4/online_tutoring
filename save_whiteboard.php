<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموحة']);
    exit();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مسموح بالوصول']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['session_id']) || !isset($data['data'])) {
    echo json_encode(['success' => false, 'message' => 'بيانات غير مكتملة']);
    exit();
}

$session_id = (int)$data['session_id'];
$whiteboard_data = $data['data'];

try {
    $stmt = $pdo->prepare("UPDATE sessions SET whiteboard_data = ? WHERE id = ?");
    $stmt->execute([$whiteboard_data, $session_id]);
    
    echo json_encode(['success' => true, 'message' => 'تم حفظ لوحة الرسم بنجاح']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في الحفظ: ' . $e->getMessage()]);
}