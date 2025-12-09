<?php
// 도메인 설정
define('DOMAIN', 'http://calabc.kiam.kr');
define('SITE_NAME', '감성 계산기');

// 데이터베이스 연결 설정
$host = 'localhost';
$dbname = 'calculator_app';
$username = 'root';
$password = 'onlyOpen12dbdb';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("데이터베이스 연결 실패: " . $e->getMessage());
}

// 세션 시작
session_start();

// 보안 헤더 설정
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// CSRF 토큰 생성
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
