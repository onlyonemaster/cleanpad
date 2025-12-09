<?php
/**
 * 라이프로그 - 메모 삭제
 */
require_once __DIR__ . '/config/config.php';
require_login();

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];
$memo_id = intval($_GET['id'] ?? 0);

if (!$memo_id) {
    redirect('/lifelog/index.php');
}

// 소유자 확인
$check_sql = "SELECT * FROM memos WHERE memo_id = :memo_id AND user_id = :user_id";
$check_stmt = $db->prepare($check_sql);
$check_stmt->execute(['memo_id' => $memo_id, 'user_id' => $user_id]);

if (!$check_stmt->fetch()) {
    die('권한이 없습니다.');
}

// 소프트 삭제
$delete_sql = "UPDATE memos SET is_deleted = 1 WHERE memo_id = :memo_id";
$delete_stmt = $db->prepare($delete_sql);
$delete_stmt->execute(['memo_id' => $memo_id]);

// 활동 로그
log_activity($user_id, 'delete_memo', 'memo', $memo_id);

redirect('/lifelog/index.php');
?>
