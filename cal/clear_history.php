<?php
require_once 'config.php';

// 로그인 체크
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => '로그인이 필요합니다.']);
    exit;
}

// POST 요청 체크
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST 요청만 허용됩니다.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // 해당 사용자의 계산 기록 모두 삭제
    $stmt = $pdo->prepare("DELETE FROM calculation_history WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    echo json_encode(['success' => true, 'message' => '계산 기록이 모두 삭제되었습니다.']);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => '계산 기록 삭제 중 오류가 발생했습니다.']);
}
?>
