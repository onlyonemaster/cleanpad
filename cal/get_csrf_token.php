<?php
require_once 'config.php';

// JSON 응답 헤더 설정
header('Content-Type: application/json');

// CSRF 토큰 반환
echo json_encode([
    'token' => $_SESSION['csrf_token'] ?? '',
    'timestamp' => time()
]);
?>
