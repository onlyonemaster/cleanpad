<?php
/**
 * 중복 체크 API (AJAX)
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');

$type = clean($_GET['type'] ?? '');
$value = clean($_GET['value'] ?? '');

if (empty($type) || empty($value)) {
    echo json_encode(['available' => false, 'message' => '필수 파라미터가 없습니다.']);
    exit;
}

try {
    $pdo = getDB();

    if ($type === 'username') {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members WHERE username = ?");
        $stmt->execute([strtolower($value)]);
        $exists = $stmt->fetch()['count'] > 0;

        if ($exists) {
            echo json_encode(['available' => false, 'message' => '이미 사용 중인 아이디입니다.']);
        } else {
            echo json_encode(['available' => true, 'message' => '사용 가능한 아이디입니다.']);
        }
    } elseif ($type === 'phone') {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members WHERE phone = ?");
        $stmt->execute([$value]);
        $exists = $stmt->fetch()['count'] > 0;

        if ($exists) {
            echo json_encode(['available' => false, 'message' => '이미 등록된 전화번호입니다.']);
        } else {
            echo json_encode(['available' => true, 'message' => '사용 가능한 전화번호입니다.']);
        }
    } else {
        echo json_encode(['available' => false, 'message' => '잘못된 타입입니다.']);
    }
} catch (PDOException $e) {
    error_log("중복 체크 오류: " . $e->getMessage());
    echo json_encode(['available' => false, 'message' => '확인 중 오류가 발생했습니다.']);
}
