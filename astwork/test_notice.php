<?php
session_start();
require_once __DIR__ . '/config/config.php';

// 관리자로 로그인 시뮬레이션 (테스트용)
$_SESSION['user_id'] = 1;

header('Content-Type: text/plain; charset=utf-8');

echo "=== Notice API Test ===\n\n";

try {
    $pdo = getDB();
    
    // 공지사항 개수 확인
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM notices');
    $count = $stmt->fetch()['count'];
    echo "Total notices in DB: $count\n\n";
    
    // 최근 공지사항 5개
    $stmt = $pdo->query('
        SELECT n.notice_id, n.title, n.is_important, n.created_at, m.name as author_name
        FROM notices n
        INNER JOIN members m ON n.author_id = m.member_id
        ORDER BY n.created_at DESC
        LIMIT 5
    ');
    $notices = $stmt->fetchAll();
    
    echo "Recent notices:\n";
    foreach ($notices as $notice) {
        echo "  ID: {$notice['notice_id']}, Title: {$notice['title']}, Author: {$notice['author_name']}\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
