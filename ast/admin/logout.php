<?php
/**
 * AST 투자컨설팅 - 관리자 로그아웃
 */
require_once __DIR__ . '/../config/config.php';

// 세션 시작 (아직 시작 안됐을 경우)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 로그 기록
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'logout', '관리자 로그아웃');
}

// 세션 삭제
$_SESSION = array();

// 세션 쿠키 삭제
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// 세션 파괴
session_destroy();

// 통합 로그인 페이지로 리다이렉트
header('Location: ' . SITE_URL . '/');
exit;
