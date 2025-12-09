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

// JSON 데이터 읽기
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['expression']) || !isset($input['result'])) {
    http_response_code(400);
    echo json_encode(['error' => '필수 데이터가 누락되었습니다.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$expression = trim($input['expression']);
$result = trim($input['result']);

// 데이터 유효성 검사
if (empty($expression) || empty($result)) {
    http_response_code(400);
    echo json_encode(['error' => '계산식과 결과를 입력해주세요.']);
    exit;
}

try {
    // 계산 기록 저장
    $stmt = $pdo->prepare("INSERT INTO calculation_history (user_id, expression, result) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $expression, $result]);
    
    echo json_encode(['success' => true, 'message' => '계산 기록이 저장되었습니다.']);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => '계산 기록 저장 중 오류가 발생했습니다.']);
}
?>
