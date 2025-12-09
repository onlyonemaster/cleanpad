<?php
require_once __DIR__ . '/config/config.php';
header('Content-Type: text/plain; charset=utf-8');

echo "=== Session Check ===\n\n";
echo "Session ID: " . session_id() . "\n";
echo "Session Cookie Path: " . session_get_cookie_params()['path'] . "\n\n";

echo "Session Data:\n";
print_r($_SESSION);
echo "\n";

$user = getCurrentUser();
echo "Current User:\n";
print_r($user);
echo "\n\n";

// 공지사항 API 직접 호출
echo "=== Testing Notice API ===\n";
try {
    $pdo = getDB();
    $stmt = $pdo->query('
        SELECT n.notice_id, n.title, n.is_important, n.created_at, m.name as author_name
        FROM notices n
        INNER JOIN members m ON n.author_id = m.member_id
        ORDER BY n.created_at DESC
        LIMIT 5
    ');
    $notices = $stmt->fetchAll();
    
    echo "Found " . count($notices) . " notices\n";
    foreach ($notices as $notice) {
        echo "  - " . $notice['title'] . " (ID: " . $notice['notice_id'] . ")\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
