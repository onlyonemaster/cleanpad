<?php
/**
 * 소개자 리워드 상태 업데이트
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => '로그인이 필요합니다.']);
    exit;
}

$currentUser = getCurrentUser();

if (!in_array($currentUser['role'], ['admin', 'headquarters'])) {
    echo json_encode(['success' => false, 'message' => '권한이 없습니다.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => '잘못된 요청입니다.']);
    exit;
}

$rewardId = isset($_POST['reward_id']) ? intval($_POST['reward_id']) : 0;
$status = isset($_POST['status']) ? clean($_POST['status']) : '';

if (!$rewardId || !in_array($status, ['pending', 'paid', 'cancelled'])) {
    echo json_encode(['success' => false, 'message' => '잘못된 파라미터입니다.']);
    exit;
}

try {
    $pdo = getDB();

    // 상태 업데이트
    $stmt = $pdo->prepare("
        UPDATE referral_rewards
        SET status = ?, updated_at = NOW()
        WHERE reward_id = ?
    ");
    $stmt->execute([$status, $rewardId]);

    // 활동 로그
    logActivity($currentUser['member_id'], 'update', "소개자 리워드 상태 변경 (ID: $rewardId, 상태: $status)", 'referral_rewards', $rewardId);

    echo json_encode(['success' => true, 'message' => '상태가 변경되었습니다.']);

} catch (PDOException $e) {
    error_log("리워드 상태 업데이트 오류: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => '데이터베이스 오류가 발생했습니다.']);
}
